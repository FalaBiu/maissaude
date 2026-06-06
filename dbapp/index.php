<?php
$config = require __DIR__ . '/config/app.php';
$refreshMs = (int)($config['refresh_ms'] ?? 300000);
?>
<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DBApp - Monitoramento MySQL</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <style>
        body { background: #f3f6fb; }
        .card-value { font-size: 1.4rem; font-weight: 700; }
        .small-muted { color: #6c757d; font-size: 0.85rem; }
        .ok-dot { width: 10px; height: 10px; border-radius: 50%; background: #28a745; display: inline-block; margin-right: 8px; }
        .table td, .table th { vertical-align: middle; }
        .wrap { white-space: normal; word-break: break-word; }
    </style>
</head>
<body>
<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">DBApp - Monitoramento MySQL</h4>
            <div class="small-muted">Auto refresh a cada 5 minutos</div>
        </div>
        <div>
            <a href="dump.php" class="btn btn-outline-dark btn-sm mr-2">Dump</a>
            <button id="btnRefresh" class="btn btn-primary btn-sm">Refresh agora</button>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body py-3">
            <div class="form-row align-items-end">
                <div class="col-md-4">
                    <label>Banco alvo</label>
                    <select id="target" class="form-control form-control-sm">
                        <option value="dev">DEV (Local)</option>
                        <option value="prd">PRD (Nuvem)</option>
                    </select>
                </div>
                <div class="col-md-8 text-md-right mt-2 mt-md-0">
                    <span class="ok-dot"></span>
                    <span id="statusText">Aguardando carregamento...</span>
                    <div class="small-muted">Última leitura: <span id="capturedAt">-</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-3 mb-3"><div class="card shadow-sm"><div class="card-body"><div class="small-muted">Uptime</div><div id="uptime" class="card-value">-</div></div></div></div>
        <div class="col-lg-3 mb-3"><div class="card shadow-sm"><div class="card-body"><div class="small-muted">Conexões Ativas</div><div id="threadsConnected" class="card-value">-</div></div></div></div>
        <div class="col-lg-3 mb-3"><div class="card shadow-sm"><div class="card-body"><div class="small-muted">QPS</div><div id="qps" class="card-value">-</div></div></div></div>
        <div class="col-lg-3 mb-3"><div class="card shadow-sm"><div class="card-body"><div class="small-muted">Tamanho do Banco</div><div id="dbSize" class="card-value">-</div></div></div></div>
    </div>

    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-header"><strong>Servidor e Carga</strong></div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tbody>
                        <tr><th>Schema</th><td id="schema">-</td></tr>
                        <tr><th>Versão</th><td id="version" class="wrap">-</td></tr>
                        <tr><th>Threads Running</th><td id="threadsRunning">-</td></tr>
                        <tr><th>Max Used Connections</th><td id="maxUsedConnections">-</td></tr>
                        <tr><th>Slow Queries</th><td id="slowQueries">-</td></tr>
                        <tr><th>Aborted Connects</th><td id="abortedConnects">-</td></tr>
                        <tr><th>Bytes Sent/Received</th><td id="bytesTraffic">-</td></tr>
                        <tr><th>Usuários Online (estimado)</th><td id="usersOnline">-</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="card shadow-sm h-100">
                <div class="card-header"><strong>Memória e InnoDB</strong></div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tbody>
                        <tr><th>Memória Configurada (aprox)</th><td id="configuredMemory">-</td></tr>
                        <tr><th>InnoDB Buffer Pool</th><td id="innodbBufferPool">-</td></tr>
                        <tr><th>Tmp Table Size</th><td id="tmpTableSize">-</td></tr>
                        <tr><th>Created Tmp Tables</th><td id="tmpTables">-</td></tr>
                        <tr><th>Created Tmp Disk Tables</th><td id="tmpDiskTables">-</td></tr>
                        <tr><th>Buffer Pool Hit Ratio</th><td id="bufferHitRatio">-</td></tr>
                        <tr><th>Rows Read / Insert / Update / Delete</th><td id="rowsOps">-</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="card shadow-sm">
                <div class="card-header"><strong>Top 10 Tabelas por Tamanho</strong></div>
                <div class="card-body p-0">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="thead-light"><tr><th>Tabela</th><th>Linhas (est.)</th><th>Tamanho</th></tr></thead>
                        <tbody id="topTablesBody"><tr><td colspan="3" class="text-center">-</td></tr></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="card shadow-sm">
                <div class="card-header"><strong>Processos Longos (>= 30s)</strong></div>
                <div class="card-body p-0">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="thead-light"><tr><th>ID</th><th>User</th><th>DB</th><th>Tempo(s)</th><th>Comando</th></tr></thead>
                        <tbody id="processBody"><tr><td colspan="5" class="text-center">-</td></tr></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const REFRESH_MS = <?php echo $refreshMs; ?>;

function fmtBytes(bytes) {
    const n = Number(bytes || 0);
    if (!Number.isFinite(n)) return '-';
    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    let v = n;
    let i = 0;
    while (v >= 1024 && i < units.length - 1) {
        v /= 1024;
        i += 1;
    }
    return `${v.toFixed(i === 0 ? 0 : 2)} ${units[i]}`;
}

function val(id, text) {
    document.getElementById(id).textContent = text;
}

function loadMetrics() {
    const target = document.getElementById('target').value;
    val('statusText', 'Carregando...');

    fetch(`api/metrics.php?target=${encodeURIComponent(target)}`)
        .then(r => r.json())
        .then(data => {
            if (!data.ok) {
                throw new Error(data.error || 'Falha ao carregar indicadores.');
            }

            val('statusText', `OK - ${data.target}`);
            val('capturedAt', data.captured_at || '-');

            val('uptime', data.server.uptime_human || '-');
            val('threadsConnected', data.workload.threads_connected ?? '-');
            val('qps', data.workload.qps ?? '-');
            val('dbSize', fmtBytes(data.database_size.total_bytes));

            val('schema', data.server.schema || '-');
            val('version', data.server.version || '-');
            val('threadsRunning', data.workload.threads_running ?? '-');
            val('maxUsedConnections', `${data.workload.max_used_connections ?? '-'} / ${data.workload.max_connections ?? '-'}`);
            val('slowQueries', data.workload.slow_queries ?? '-');
            val('abortedConnects', data.workload.aborted_connects ?? '-');
            val('bytesTraffic', `${fmtBytes(data.workload.bytes_sent)} / ${fmtBytes(data.workload.bytes_received)}`);

            const users = data.app_users_online || {};
            val('usersOnline', users.available ? `${users.count} (${users.method})` : (users.note || 'Indisponível'));

            val('configuredMemory', fmtBytes(data.memory.configured_memory_bytes));
            val('innodbBufferPool', fmtBytes(data.memory.innodb_buffer_pool_size));
            val('tmpTableSize', fmtBytes(data.memory.tmp_table_size));
            val('tmpTables', data.memory.created_tmp_tables ?? '-');
            val('tmpDiskTables', data.memory.created_tmp_disk_tables ?? '-');
            val('bufferHitRatio', `${data.innodb.buffer_pool_hit_ratio ?? 0}%`);
            val('rowsOps', `${data.innodb.rows_read} / ${data.innodb.rows_inserted} / ${data.innodb.rows_updated} / ${data.innodb.rows_deleted}`);

            const topTablesBody = document.getElementById('topTablesBody');
            const top = data.top_tables || [];
            if (!top.length) {
                topTablesBody.innerHTML = '<tr><td colspan="3" class="text-center">Sem dados</td></tr>';
            } else {
                topTablesBody.innerHTML = top.map(t => `<tr><td>${t.table}</td><td>${t.rows}</td><td>${fmtBytes(t.total_bytes)}</td></tr>`).join('');
            }

            const processBody = document.getElementById('processBody');
            const proc = (data.processlist && data.processlist.long_running) ? data.processlist.long_running : [];
            if (!proc.length) {
                processBody.innerHTML = '<tr><td colspan="5" class="text-center">Sem processos longos</td></tr>';
            } else {
                processBody.innerHTML = proc.map(p => `<tr><td>${p.id}</td><td>${p.user}</td><td>${p.db || '-'}</td><td>${p.time}</td><td>${p.command}</td></tr>`).join('');
            }
        })
        .catch(err => {
            val('statusText', 'Erro: ' + err.message);
        });
}

document.getElementById('target').addEventListener('change', loadMetrics);
document.getElementById('btnRefresh').addEventListener('click', loadMetrics);

loadMetrics();
setInterval(loadMetrics, REFRESH_MS);
</script>
</body>
</html>
