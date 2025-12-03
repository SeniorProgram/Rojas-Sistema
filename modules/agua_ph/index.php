<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';
$floors = [1=>'Piso 1 – Facturación',2=>'Piso 2 – Gerencia',3=>'Piso 3 – Fiscalización',4=>'Piso 4 – Contabilidad'];
$hasTbl = $conexion->query("SHOW TABLES LIKE 'ph_mediciones'");
$useDb = $hasTbl && $hasTbl->num_rows>0;
$months = ["Sep","Oct","Nov"];
$dataByDispenser = [
  $floors[1]=>[6.2,6.4,7.1],
  $floors[2]=>[6.0,6.3,6.9],
  $floors[3]=>[7.8,7.6,7.4],
  $floors[4]=>[6.3,6.5,7.0]
];
if ($useDb) {
    $qMonths = $conexion->query("SELECT DATE_FORMAT(fecha,'%b') label, DATE_FORMAT(fecha,'%Y-%m') ym FROM ph_mediciones GROUP BY ym ORDER BY ym DESC LIMIT 6");
    $labels = [];
    if ($qMonths) { while($r=$qMonths->fetch_assoc()){ $labels[]=$r['label']; } }
    if (!empty($labels)) { sort($labels); $months = $labels; }
    $dataByDispenser = [];
    foreach ($floors as $pid=>$name) {
        $stmt = $conexion->prepare("SELECT DATE_FORMAT(fecha,'%b') label, ph FROM ph_mediciones WHERE piso = ? AND fecha >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) ORDER BY fecha ASC");
        $stmt->bind_param("i", $pid);
        $stmt->execute();
        $rs = $stmt->get_result();
        $series = [];
        while($row=$rs->fetch_assoc()){ $series[] = round((float)$row['ph'],2); }
        if (!empty($series)) { $dataByDispenser[$name] = $series; }
    }
}
?>
<style>
body{background:#f8fafc}
.page-header{background:linear-gradient(135deg,#0ea5e9,#0369a1);color:#fff;padding:2rem;margin-bottom:2rem}
.page-title{font-size:1.8rem;font-weight:800;display:flex;align-items:center;gap:.75rem}
.card{border-radius:14px;box-shadow:0 4px 16px rgba(2,6,23,.08)}
.card .card-body{padding:1.25rem 1.25rem}
.stat{display:flex;gap:1rem}
.stat .num{font-size:1.6rem;font-weight:800}
.legend span{display:inline-block;margin-right:1rem}
.legend i{display:inline-block;width:12px;height:12px;margin-right:6px;border-radius:2px}
.legend .acid i{background:#ef4444}
.legend .neutral i{background:#22c55e}
.legend .alk i{background:#3b82f6}
.risk-card{border-left:6px solid #ef4444;background:#fff7f7}
.chip{display:inline-flex;align-items:center;gap:.4rem;padding:.35rem .6rem;border-radius:999px;background:#f1f5f9}
.chip .badge{border-radius:999px}
.tiles{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:1rem}
.tiles{margin-bottom:2rem}
.section-gap{margin-top:2rem}
.tile{border-radius:16px;box-shadow:0 8px 24px rgba(2,6,23,.12);color:#fff;padding:1rem 1.2rem}
.tile .t-title{display:flex;align-items:center;gap:.6rem;font-weight:700}
.tile .t-num{font-size:2rem;font-weight:800;margin:.25rem 0}
.tile .t-sub{opacity:.9}
.tile-acid{background:linear-gradient(135deg,#ef4444,#b91c1c)}
.tile-neutral{background:linear-gradient(135deg,#22c55e,#166534)}
.tile-alk{background:linear-gradient(135deg,#3b82f6,#1e40af)}
@media (max-width: 992px){.tiles{grid-template-columns:1fr}}
</style>

<div class="container py-3">
  <div class="page-header">
    <div class="page-title"><i class="fas fa-tint"></i><span>Niveles de pH en dispensadores</span></div>
    <div>Últimos meses · revisión técnica</div>
  </div>

  <div class="tiles">
    <div class="tile tile-acid">
      <div class="t-title"><i class="fas fa-arrow-down"></i><span>pH bajos</span></div>
      <div class="t-num" id="acidCount">0</div>
      <div class="t-sub" id="acidFloor">—</div>
    </div>
    <div class="tile tile-neutral">
      <div class="t-title"><i class="fas fa-equals"></i><span>pH neutrales</span></div>
      <div class="t-num" id="neutralCount">0</div>
      <div class="t-sub" id="neutralFloor">—</div>
    </div>
    <div class="tile tile-alk">
      <div class="t-title"><i class="fas fa-arrow-up"></i><span>pH altos</span></div>
      <div class="t-num" id="alkCount">0</div>
      <div class="t-sub" id="alkFloor">—</div>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-4">
      <div class="card h-100">
        <div class="card-body">
          <h5 class="card-title">Resumen</h5>
          <div class="stat mb-3">
            <div><div class="text-muted">Dispensadores</div><div class="num" id="dispCount">0</div></div>
            <div><div class="text-muted">Meses analizados</div><div class="num" id="monthsCount">0</div></div>
            <div><div class="text-muted">Índice neutral</div><div class="num" id="neutralIndex">0%</div></div>
          </div>
          <div class="legend"><span class="acid"><i></i>Ácido (&lt;6.5)</span><span class="neutral"><i></i>Neutral (6.5–7.5)</span><span class="alk"><i></i>Alcalino (&gt;7.5)</span></div>
        </div>
      </div>
    </div>
    <div class="col-lg-8">
      <div class="card h-100">
        <div class="card-body">
          <h5 class="card-title">pH promedio por mes</h5>
          <canvas id="phLine"></canvas>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-body">
          <h5 class="card-title">Distribución último mes</h5>
          <canvas id="phBars"></canvas>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-body">
          <h5 class="card-title">Detalle por dispensador</h5>
          <div class="table-responsive">
            <table class="table table-striped">
              <thead><tr><th>Dispensador</th><th>Último pH</th><th>Tendencia</th></tr></thead>
              <tbody id="dispTable"></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4 section-gap">
    <div class="col-12">
      <div class="card risk-card">
        <div class="card-body">
          <h5 class="card-title">Incidencias de pH no neutro</h5>
          <div id="riskAlert" class="alert alert-warning mb-3"></div>
          <div id="riskSummary" class="mb-2"></div>
          <div id="riskList" class="d-flex flex-wrap gap-2"></div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4 section-gap">
    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title">Histórico (Sep–Nov)</h5>
          <div class="row g-2 mb-3">
            <div class="col-sm-4">
              <select id="fMonth" class="form-select">
                <option value="">Todos</option>
                <option>Sep</option>
                <option>Oct</option>
                <option>Nov</option>
              </select>
            </div>
            <div class="col-sm-4">
              <select id="fFloor" class="form-select">
                <option value="">Todos los pisos</option>
                <option>Piso 1 – Facturación</option>
                <option>Piso 2 – Gerencia</option>
                <option>Piso 3 – Fiscalización</option>
                <option>Piso 4 – Contabilidad</option>
              </select>
            </div>
            <div class="col-sm-4">
              <input id="fText" class="form-control" placeholder="Búsqueda rápida (piso)">
            </div>
          </div>
          <div class="table-responsive">
            <table class="table table-hover">
              <thead><tr><th>Mes</th><th>Piso</th><th>pH</th><th>Estado</th></tr></thead>
              <tbody id="histTable"></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const floorsList=["Piso 1 – Facturación","Piso 2 – Gerencia","Piso 3 – Fiscalización","Piso 4 – Contabilidad"]
const months=["Sep","Oct","Nov"]
const historicalData=[
  {month:"Sep",floor:"Piso 1 – Facturación",ph:6.20},{month:"Sep",floor:"Piso 1 – Facturación",ph:6.35},{month:"Sep",floor:"Piso 1 – Facturación",ph:6.40},
  {month:"Oct",floor:"Piso 1 – Facturación",ph:6.30},{month:"Oct",floor:"Piso 1 – Facturación",ph:6.45},{month:"Oct",floor:"Piso 1 – Facturación",ph:6.50},
  {month:"Nov",floor:"Piso 1 – Facturación",ph:6.80},{month:"Nov",floor:"Piso 1 – Facturación",ph:7.00},{month:"Nov",floor:"Piso 1 – Facturación",ph:7.10},

  {month:"Sep",floor:"Piso 2 – Gerencia",ph:6.00},{month:"Sep",floor:"Piso 2 – Gerencia",ph:6.20},{month:"Sep",floor:"Piso 2 – Gerencia",ph:6.30},
  {month:"Oct",floor:"Piso 2 – Gerencia",ph:6.20},{month:"Oct",floor:"Piso 2 – Gerencia",ph:6.40},{month:"Oct",floor:"Piso 2 – Gerencia",ph:6.50},
  {month:"Nov",floor:"Piso 2 – Gerencia",ph:6.70},{month:"Nov",floor:"Piso 2 – Gerencia",ph:6.90},{month:"Nov",floor:"Piso 2 – Gerencia",ph:7.00},

  {month:"Sep",floor:"Piso 3 – Fiscalización",ph:7.80},{month:"Sep",floor:"Piso 3 – Fiscalización",ph:7.70},{month:"Sep",floor:"Piso 3 – Fiscalización",ph:7.60},
  {month:"Oct",floor:"Piso 3 – Fiscalización",ph:7.60},{month:"Oct",floor:"Piso 3 – Fiscalización",ph:7.50},{month:"Oct",floor:"Piso 3 – Fiscalización",ph:7.40},
  {month:"Nov",floor:"Piso 3 – Fiscalización",ph:7.30},{month:"Nov",floor:"Piso 3 – Fiscalización",ph:7.20},{month:"Nov",floor:"Piso 3 – Fiscalización",ph:7.10},

  {month:"Sep",floor:"Piso 4 – Contabilidad",ph:6.30},{month:"Sep",floor:"Piso 4 – Contabilidad",ph:6.40},{month:"Sep",floor:"Piso 4 – Contabilidad",ph:6.50},
  {month:"Oct",floor:"Piso 4 – Contabilidad",ph:6.50},{month:"Oct",floor:"Piso 4 – Contabilidad",ph:6.60},{month:"Oct",floor:"Piso 4 – Contabilidad",ph:6.70},
  {month:"Nov",floor:"Piso 4 – Contabilidad",ph:6.90},{month:"Nov",floor:"Piso 4 – Contabilidad",ph:7.00},{month:"Nov",floor:"Piso 4 – Contabilidad",ph:7.10}
]
const avg=(arr)=>arr.reduce((a,b)=>a+b,0)/arr.length
const dataByDispenser={}
floorsList.forEach(f=>{dataByDispenser[f]=months.map(m=>{const vals=historicalData.filter(d=>d.floor===f&&d.month===m).map(d=>d.ph);return vals.length?+avg(vals).toFixed(2):null})})
const monthAvg=months.map(m=>{const vals=historicalData.filter(d=>d.month===m).map(d=>d.ph);return vals.length?+avg(vals).toFixed(2):null})
document.getElementById("dispCount").textContent=floorsList.length
document.getElementById("monthsCount").textContent=months.length
const neutralAll=historicalData.filter(d=>d.ph>=6.5&&d.ph<=7.5).length
document.getElementById("neutralIndex").textContent=Math.round((neutralAll/historicalData.length)*100)+"%"
const lastMonth=months[months.length-1]
const lastVals=historicalData.filter(d=>d.month===lastMonth).map(d=>d.ph)
const dist={acid:lastVals.filter(v=>v<6.5).length,neutral:lastVals.filter(v=>v>=6.5&&v<=7.5).length,alk:lastVals.filter(v=>v>7.5).length}
const nonNeutral=historicalData.filter(d=>d.ph<6.5||d.ph>7.5)
const counts={}
floorsList.forEach(f=>{counts[f]=nonNeutral.filter(d=>d.floor===f).length})
let worstFloor=floorsList[0];let worstCount=counts[worstFloor]
floorsList.forEach(f=>{if(counts[f]>worstCount){worstFloor=f;worstCount=counts[f]}})
const totalInc=nonNeutral.length
const riskAlert=document.getElementById('riskAlert')
riskAlert.textContent=`Incidencias no neutrales: ${totalInc}. Piso con más incidencias: ${worstFloor} (${worstCount}).`
riskAlert.className= `alert ${worstCount>6?'alert-danger':(worstCount>0?'alert-warning':'alert-success')} mb-3`
document.getElementById('riskSummary').textContent=`Detalle por piso:`
const riskList=document.getElementById('riskList')
floorsList.forEach(f=>{const div=document.createElement('div');div.className='chip';div.innerHTML=`<span>${f}</span><span class="badge bg-${counts[f]>6?'danger':(counts[f]>0?'warning':'success')}">${counts[f]}</span>`;riskList.appendChild(div)})

const acidData=historicalData.filter(d=>d.ph<6.5)
const neutralData=historicalData.filter(d=>d.ph>=6.5&&d.ph<=7.5)
const alkData=historicalData.filter(d=>d.ph>7.5)
document.getElementById('acidCount').textContent=acidData.length
document.getElementById('neutralCount').textContent=neutralData.length
document.getElementById('alkCount').textContent=alkData.length
const acidByFloor={};floorsList.forEach(f=>acidByFloor[f]=acidData.filter(d=>d.floor===f).length)
const neutralByFloor={};floorsList.forEach(f=>neutralByFloor[f]=neutralData.filter(d=>d.floor===f).length)
const alkByFloor={};floorsList.forEach(f=>alkByFloor[f]=alkData.filter(d=>d.floor===f).length)
let topAcid=floorsList[0];floorsList.forEach(f=>{if(acidByFloor[f]>acidByFloor[topAcid]) topAcid=f})
let topNeutral=floorsList[0];floorsList.forEach(f=>{if(neutralByFloor[f]>neutralByFloor[topNeutral]) topNeutral=f})
let topAlk=floorsList[0];floorsList.forEach(f=>{if(alkByFloor[f]>alkByFloor[topAlk]) topAlk=f})
document.getElementById('acidFloor').textContent=`Más bajos: ${topAcid} (${acidByFloor[topAcid]})`
document.getElementById('neutralFloor').textContent=`Más neutrales: ${topNeutral} (${neutralByFloor[topNeutral]})`
document.getElementById('alkFloor').textContent=`Más altos: ${topAlk} (${alkByFloor[topAlk]})`
const tbody=document.getElementById("dispTable")
Object.entries(dataByDispenser).forEach(([name,series])=>{
  const last=series[series.length-1]
  const prev=series[series.length-2] ?? last
  const trend=last-prev
  const tr=document.createElement("tr")
  const t1=document.createElement("td");t1.textContent=name
  const t2=document.createElement("td");t2.textContent=last.toFixed(2)
  const t3=document.createElement("td");t3.innerHTML=(trend>0?"<span class='text-success'>▲ ":trend<0?"<span class='text-danger'>▼ ":"<span>")+Math.abs(trend).toFixed(2)+"</span>"
  tr.appendChild(t1);tr.appendChild(t2);tr.appendChild(t3);tbody.appendChild(tr)
})
new Chart(document.getElementById("phLine"),{type:"line",data:{labels:months,datasets:[{label:"pH promedio",data:monthAvg,borderColor:"#0ea5e9",backgroundColor:"rgba(14,165,233,.2)",tension:.25}]},options:{animation:{duration:1200,easing:'easeOutQuart'},plugins:{legend:{display:false}},scales:{y:{min:6,max:8}}}})
const countsByMonth=months.map(m=>{const acid=historicalData.filter(d=>d.month===m&&d.ph<6.5).length;const neutral=historicalData.filter(d=>d.month===m&&d.ph>=6.5&&d.ph<=7.5).length;const alk=historicalData.filter(d=>d.month===m&&d.ph>7.5).length;return {acid,neutral,alk}})
new Chart(document.getElementById("phBars"),{type:"bar",data:{labels:months,datasets:[{label:"Ácido",data:countsByMonth.map(x=>x.acid),backgroundColor:"#ef4444"},{label:"Neutral",data:countsByMonth.map(x=>x.neutral),backgroundColor:"#22c55e"},{label:"Alcalino",data:countsByMonth.map(x=>x.alk),backgroundColor:"#3b82f6"}]},options:{animation:{duration:1000,easing:'easeOutCubic'},plugins:{legend:{display:true}},scales:{y:{beginAtZero:true,precision:0}}}})

const histRows=historicalData.map(d=>{const state=d.ph<6.5?'<span class="badge bg-danger">Ácido</span>':(d.ph>7.5?'<span class="badge bg-primary">Alcalino</span>':'<span class="badge bg-success">Neutral</span>');return {month:d.month,floor:d.floor,ph:d.ph,state}})
const histTable=document.getElementById('histTable')
function renderHist(){
  const fm=document.getElementById('fMonth').value
  const ff=document.getElementById('fFloor').value
  const ft=(document.getElementById('fText').value||'').toLowerCase()
  histTable.innerHTML=''
  histRows.filter(r=>(!fm||r.month===fm)&&(!ff||r.floor===ff)&&(!ft||r.floor.toLowerCase().includes(ft))).forEach(r=>{
    const tr=document.createElement('tr')
    tr.innerHTML=`<td>${r.month}</td><td>${r.floor}</td><td>${r.ph.toFixed(2)}</td><td>${r.state}</td>`
    histTable.appendChild(tr)
  })
}
document.getElementById('fMonth').addEventListener('change',renderHist)
document.getElementById('fFloor').addEventListener('change',renderHist)
document.getElementById('fText').addEventListener('input',renderHist)
renderHist()
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
