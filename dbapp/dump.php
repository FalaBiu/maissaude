<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DBApp - Dump PRD para DEV</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <style>
        body { background: #f3f6fb; }
        .step-ok { color: #1f7a35; font-weight: 600; }
        .step-error { color: #a32020; font-weight: 600; }
        .mono { font-family: Consolas, Menlo, monospace; font-size: 0.9rem; }
    </style>
</head>
<body>
<div class="container p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Dump PRD para DEV</h4>
        <a href="index.php" class="btn btn-outline-dark btn-sm">Voltar</a>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <p class="mb-2"><strong>Fluxo executado:</strong></p>
            <ol class="mb-3">
                <li>Dump da PRD (nuvem)</li>
                <li>Backup full do DEV em <span class="mono">D:\backup\dbapp</span></li>
                <li>Importacao da PRD no DEV</li>
                <li>Prefixo <span class="mono">DEV - </span> na tabela <span class="mono">UNIDADE</span></li>
                <li>Registro da data do dump na tabela <span class="mono">DBAPP_DUMP_LOG</span></li>
            </ol>
            <button id="btnRun" class="btn btn-danger">Executar Dump PRD -> DEV</button>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-header"><strong>Ultimo Dump</strong></div>
        <div class="card-body" id="lastDump">Carregando...</div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header"><strong>Status da Execucao</strong></div>
        <div class="card-body" id="runStatus">Nenhuma execucao iniciada.</div>
    </div>
</div>

<script>
const STEP_LABELS = {
    dump_prd_source: 'Dump da PRD',
    backup_dev_full: 'Backup do DEV',
    import_prd_into_dev: 'Importacao PRD -> DEV',
    prefix_unidade_dev: 'Prefixo DEV em UNIDADE',
    confirm_without_backup: 'Confirmacao sem backup',
};

const runState = {
    started_at: null,
    finished_at: null,
    status: 'RUNNING',
    backup_file: '-',
    source_dump_file: '-',
    message: 'Executando...',
    steps: [],
};

function loadLastDump() {
    fetch('api/dump.php?action=last')
        .then(async r => {
            const text = await r.text();
            if (!text || !text.trim()) {
                throw new Error('Resposta vazia do endpoint de ultimo dump.');
            }
            try {
                return JSON.parse(text);
            } catch (e) {
                throw new Error('Resposta invalida do endpoint de ultimo dump: ' + text.substring(0, 200));
            }
        })
        .then(data => {
            if (!data.ok) throw new Error(data.error || 'Falha ao carregar ultimo dump.');

            const box = document.getElementById('lastDump');
            const d = data.last_dump;
            if (!d) {
                box.innerHTML = 'Nenhum dump registrado ainda.';
                return;
            }

            box.innerHTML = `
                <div><strong>Status:</strong> ${d.STATUS}</div>
                <div><strong>Inicio:</strong> ${d.STARTED_AT || '-'}</div>
                <div><strong>Fim:</strong> ${d.FINISHED_AT || '-'}</div>
                <div><strong>Backup DEV:</strong> <span class="mono">${d.BACKUP_FILE || '-'}</span></div>
                <div><strong>Dump PRD:</strong> <span class="mono">${d.SOURCE_DUMP_FILE || '-'}</span></div>
                <div><strong>Mensagem:</strong> ${d.MESSAGE || '-'}</div>
            `;
        })
        .catch(err => {
            document.getElementById('lastDump').innerHTML = `<span class="text-danger">${err.message}</span>`;
        });
}

function renderRunStatus(result) {
    const box = document.getElementById('runStatus');
    const steps = result.steps || [];

    const stepsHtml = steps.map(s => {
        const css = s.ok ? 'step-ok' : 'step-error';
        const icon = s.ok ? 'OK' : 'ERRO';
        return `<li><span class="${css}">[${icon}] ${s.name}</span><br><span>${s.message}</span></li>`;
    }).join('');

    box.innerHTML = `
        <div><strong>Status Final:</strong> ${result.status || (result.ok ? 'OK' : 'ERROR')}</div>
        <div><strong>Inicio:</strong> ${result.started_at || '-'}</div>
        <div><strong>Fim:</strong> ${result.finished_at || '-'}</div>
        <div><strong>Backup DEV:</strong> <span class="mono">${result.backup_file || '-'}</span></div>
        <div><strong>Dump PRD:</strong> <span class="mono">${result.source_dump_file || '-'}</span></div>
        <div><strong>Mensagem:</strong> ${result.message || '-'}</div>
        <hr>
        <ol>${stepsHtml || '<li>Sem etapas</li>'}</ol>
    `;
}

function upsertStep(step) {
    const idx = runState.steps.findIndex(s => s.name === step.name);
    if (idx >= 0) {
        runState.steps[idx] = { ...runState.steps[idx], ...step };
    } else {
        runState.steps.push(step);
    }
}

function markStepRunning(name, at) {
    upsertStep({
        name,
        ok: null,
        message: 'Executando...',
        started_at: at || '-',
    });
}

function renderLiveStatus() {
    const box = document.getElementById('runStatus');
    const stepsHtml = runState.steps.map(s => {
        let css = 'text-secondary';
        let icon = '...';
        if (s.ok === true) {
            css = 'step-ok';
            icon = 'OK';
        } else if (s.ok === false) {
            css = 'step-error';
            icon = 'ERRO';
        }

        const label = STEP_LABELS[s.name] || s.name;
        return `<li><span class="${css}">[${icon}] ${label}</span><br><span>${s.message || '-'}</span></li>`;
    }).join('');

    box.innerHTML = `
        <div><strong>Status Final:</strong> ${runState.status || 'RUNNING'}</div>
        <div><strong>Inicio:</strong> ${runState.started_at || '-'}</div>
        <div><strong>Fim:</strong> ${runState.finished_at || '-'}</div>
        <div><strong>Backup DEV:</strong> <span class="mono">${runState.backup_file || '-'}</span></div>
        <div><strong>Dump PRD:</strong> <span class="mono">${runState.source_dump_file || '-'}</span></div>
        <div><strong>Mensagem:</strong> ${runState.message || '-'}</div>
        <hr>
        <ol>${stepsHtml || '<li>Aguardando etapas...</li>'}</ol>
    `;
}

function runDump() {
    runDumpRequest(false);
}

function runDumpRequest(confirmWithoutBackup) {
    const btn = document.getElementById('btnRun');
    btn.disabled = true;
    btn.textContent = 'Executando...';

    runState.started_at = new Date().toLocaleString('pt-BR');
    runState.finished_at = null;
    runState.status = 'RUNNING';
    runState.backup_file = '-';
    runState.source_dump_file = '-';
    runState.message = 'Execucao iniciada...';
    runState.steps = [];
    renderLiveStatus();

    const qs = new URLSearchParams({ action: 'run' });
    if (confirmWithoutBackup) {
        qs.set('confirm_without_backup', '1');
    }

    const es = new EventSource('api/dump_stream.php?' + qs.toString());
    let completed = false;

    es.addEventListener('progress', (ev) => {
        try {
            const data = JSON.parse(ev.data || '{}');

            if (data.type === 'started') {
                runState.message = data.message || 'Execucao iniciada.';
                runState.started_at = data.at || runState.started_at;
            }

            if (data.type === 'step_started') {
                markStepRunning(data.name, data.at || '-');
                runState.message = 'Executando: ' + (STEP_LABELS[data.name] || data.name);
            }

            if (data.type === 'step_finished' && data.step) {
                upsertStep(data.step);
                runState.message = data.step.ok
                    ? 'Etapa concluida: ' + (STEP_LABELS[data.step.name] || data.step.name)
                    : 'Falha na etapa: ' + (STEP_LABELS[data.step.name] || data.step.name);
            }

            if (data.type === 'wait_confirmation' && data.result) {
                completed = true;
                es.close();
                renderRunStatus(data.result);
                const proceed = window.confirm((data.result.message || 'Backup falhou.') + '\n\nDeseja prosseguir com o dump mesmo assim?');
                if (proceed) {
                    runDumpRequest(true);
                    return;
                }
                btn.disabled = false;
                btn.textContent = 'Executar Dump PRD -> DEV';
                return;
            }

            if (data.type === 'completed' && data.result) {
                completed = true;
                es.close();
                renderRunStatus(data.result);
                loadLastDump();
                btn.disabled = false;
                btn.textContent = 'Executar Dump PRD -> DEV';
                return;
            }

            renderLiveStatus();
        } catch (e) {
            document.getElementById('runStatus').innerHTML = `<span class="text-danger">Erro ao ler progresso: ${e.message}</span>`;
        }
    });

    es.addEventListener('result', (ev) => {
        try {
            const result = JSON.parse(ev.data || '{}');
            completed = true;
            renderRunStatus(result);
            loadLastDump();
        } catch (e) {
            document.getElementById('runStatus').innerHTML = `<span class="text-danger">Erro ao ler resultado final: ${e.message}</span>`;
        } finally {
            es.close();
            btn.disabled = false;
            btn.textContent = 'Executar Dump PRD -> DEV';
        }
    });

    es.addEventListener('error', (ev) => {
        if (completed) {
            return;
        }

        const msg = (ev && ev.data) ? ev.data : 'Conexao de progresso interrompida.';
        document.getElementById('runStatus').innerHTML = `<span class="text-danger">Erro: ${msg}</span>`;
        es.close();
        btn.disabled = false;
        btn.textContent = 'Executar Dump PRD -> DEV';
    });
}

document.getElementById('btnRun').addEventListener('click', runDump);
loadLastDump();
</script>
</body>
</html>
