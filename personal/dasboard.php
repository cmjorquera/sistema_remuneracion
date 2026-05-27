<style>
    
    /* Layout general */
.dashboard-colegio {
  --card-bg:#ffffff;
  --card-bd:#e8e8ef;
  --ink:#1e293b;
  --muted:#6b7280;
  --accent:#3b82f6;
  --accent-2:#60a5fa;
  --pink:#f472b6;
  --teal:#14b8a6;
  --warn:#f59e0b;
  --ok:#22c55e;

  display:grid;
  gap:16px;
  grid-template-columns: repeat(12, 1fr);
  padding:12px;
  background:#f7f7fb;
}

/* Tarjetas */
.card-dashboard{
  background:var(--card-bg);
  border:1px solid var(--card-bd);
  border-radius:14px;
  padding:12px 14px;
  box-shadow: 0 1px 0 rgba(0,0,0,.02);
}
.card-dashboard:nth-child(1){ grid-column: span 7; }
.card-dashboard:nth-child(2){ grid-column: span 5; }
.card-dashboard:nth-child(3){ grid-column: span 7; }
.card-dashboard:nth-child(4){ grid-column: span 5; }

.card-head{
  display:flex;
  align-items:center;
  justify-content:space-between;
  margin-bottom:10px;
  border-bottom:1px dashed var(--card-bd);
  padding-bottom:6px;
}
.card-head h6{ font-size:15px; color:var(--ink); font-weight:700; }

.card-body-grid{
  display:grid;
  grid-template-columns: repeat(12, 1fr);
  gap:12px;
}
.kpi{ grid-column: span 3; }
.mini-bars{ grid-column: span 6; }
.barchart{ grid-column: span 3; }

/* KPI */
.kpi-title{ color:var(--muted); font-size:12px; }
.kpi-number{ font-size:36px; font-weight:700; color:var(--ink); line-height:1; }
.kpi-number.small{ font-size:26px; }
.kpi-subgrid{
  display:grid; grid-template-columns: repeat(4, 1fr); gap:10px;
}
.kpi-subtitle{ color:var(--muted); font-size:12px; }

/* Mini barras (contratos) */
.mini-title{ color:var(--muted); font-size:12px; margin-bottom:6px; }
.mini-row{ display:grid; grid-template-columns: 90px 1fr 40px; align-items:center; gap:8px; margin:6px 0; }
.mini-row > span{ font-size:12px; color:var(--ink); }
.mini-bar{ height:8px; background:#eef2ff; border-radius:6px; overflow:hidden; }
.mini-bar > div{ height:100%; background:linear-gradient(90deg, var(--accent), var(--accent-2)); width:35%; }

/* Barchart simple */
.bars-x{ display:grid; gap:8px; }
.bar-x{ display:grid; grid-template-columns: 40px 1fr; align-items:center; gap:8px; }
.bar-x span{ font-size:12px; color:var(--muted); }
.bar-x div{ height:10px; background: #e5e7eb; border-radius:6px; position:relative; }
.bar-x div::after{
  content:""; position:absolute; inset:0; width:var(--w,40%); background:var(--teal);
  border-radius:6px;
}

/* Leyenda + barras apiladas */
.legend{ display:flex; gap:10px; }
.lg{ font-size:11px; color:var(--muted); padding-left:14px; position:relative; }
.lg::before{ content:""; position:absolute; left:0; top:50%; transform:translateY(-50%); width:8px; height:8px; border-radius:2px; }
.lg-1::before{ background:#1f6feb; }
.lg-2::before{ background:#94a3b8; }
.lg-3::before{ background:#a78bfa; }

.stacked{ display:grid; gap:10px; }
.stack-row{ display:grid; grid-template-columns: 28px 1fr 40px; gap:10px; align-items:center; }
.stack-label{ font-size:12px; color:var(--muted); }
.stack-bar{ display:flex; height:16px; background:#eef2ff; border-radius:8px; overflow:hidden; }
.s{ height:100%; }
.s1{ background:#1f6feb; width:var(--w); }
.s2{ background:#94a3b8; width:var(--w); }
.s3{ background:#a78bfa; width:var(--w); }
.stack-val{ font-size:12px; color:var(--ink); text-align:right; }

/* Línea mini (sparkline de columnas) */
.line-mini .sparkline{ display:flex; gap:6px; align-items:flex-end; height:64px; margin-top:6px; }
.line-mini .sparkline > div{ width:14%; height: var(--h,60%); background:#c7d2fe; border-radius:4px; }

/* Perfil / Detalle de contrato */
.perfil-grid{
  display:grid; gap:14px;
  grid-template-columns: 220px 1fr;
  align-items:flex-start;
}
.perfil-left{ text-align:center; }
.avatar{ width:160px; height:160px; border-radius:100px; overflow:hidden; margin:0 auto 10px; border:1px solid var(--card-bd); }
.avatar img{ width:100%; height:100%; object-fit:cover; }
.perfil-nombre{ font-weight:700; color:var(--ink); font-size:18px; margin-bottom:8px; }
.chips{ display:flex; flex-wrap:wrap; gap:6px; justify-content:center; }
.chip{
  background:#e8f0ff; color:#1f6feb; border:1px solid #d7e3ff;
  padding:4px 8px; border-radius:999px; font-size:12px;
}
.chip.info{ background:#e6fffb; color:#0f766e; border-color:#ccfbf1; }
.chip.soft{ background:#f4f4f5; color:#3f3f46; border-color:#e7e7ea; }

.perfil-right{ display:grid; gap:10px; }
.info-grid{ display:grid; grid-template-columns: repea

</style>



<!-- DASHBOARD COLEGIO -->
<div class="dashboard-colegio container-fluid">

  <!-- Resumen del Colegio -->
  <section class="card-dashboard">
    <header class="card-head">
      <h6 class="m-0">Resumen del Colegio</h6>
    </header>
    <div class="card-body-grid">
      <div class="kpi">
        <div class="kpi-title">Cantidad total de funcionarios</div>
        <div id="kpiTotalFuncionarios" class="kpi-number">120</div>
      </div>

      <div class="mini-bars">
        <div class="mini-title">Contrato</div>
        <div class="mini-row">
          <span>Planta</span>
          <div class="mini-bar"><div id="barPlanta" style="width:65%"></div></div>
          <span id="valPlanta">75</span>
        </div>
        <div class="mini-row">
          <span>Reemplazo</span>
          <div class="mini-bar"><div id="barReemplazo" style="width:25%"></div></div>
          <span id="valReemplazo">30</span>
        </div>
        <div class="mini-row">
          <span>Honorarios</span>
          <div class="mini-bar"><div id="barHonorarios" style="width:10%"></div></div>
          <span id="valHonorarios">15</span>
        </div>
      </div>

      <div class="kpi">
        <div class="kpi-title">Promedio de horas por funcionario</div>
        <div id="kpiPromHoras" class="kpi-number">35,2</div>
      </div>

      <div class="barchart">
        <div class="mini-title">Evolución de horas totales por funcionario</div>
        <div class="bars-x">
          <div class="bar-x"><span>2021</span><div style="--w:40%"></div></div>
          <div class="bar-x"><span>2022</span><div style="--w:55%"></div></div>
          <div class="bar-x"><span>2023</span><div style="--w:48%"></div></div>
        </div>
      </div>
    </div>
  </section>

  <!-- Distribución Docente -->
  <section class="card-dashboard">
    <header class="card-head">
      <h6 class="m-0">Distribución Docente</h6>
      <div class="legend">
        <span class="lg lg-1">Horas lectivas</span>
        <span class="lg lg-2">Horas no lectivas</span>
        <span class="lg lg-3">Horas Técnico-Pedagógicas</span>
      </div>
    </header>
    <div class="stacked">
      <!-- Fila por docente/área/curso (placeholder) -->
      <div class="stack-row">
        <div class="stack-label">A</div>
        <div class="stack-bar">
          <div class="s s1" style="--w:40%"></div>
          <div class="s s2" style="--w:25%"></div>
          <div class="s s3" style="--w:20%"></div>
        </div>
        <div class="stack-val">~85</div>
      </div>

      <div class="stack-row">
        <div class="stack-label">B</div>
        <div class="stack-bar">
          <div class="s s1" style="--w:30%"></div>
          <div class="s s2" style="--w:30%"></div>
          <div class="s s3" style="--w:15%"></div>
        </div>
        <div class="stack-val">~75</div>
      </div>
      <!-- agrega más filas dinámicamente -->
    </div>
  </section>

  <!-- Gestión de Funcionarios -->
  <section class="card-dashboard">
    <header class="card-head">
      <h6 class="m-0">Gestión de Funcionarios</h6>
    </header>
    <div class="card-body-grid">
      <div class="kpi">
        <div class="kpi-subgrid">
          <div>
            <div class="kpi-subtitle">Dotación actual</div>
            <div id="kpiDotacion" class="kpi-number small">110</div>
          </div>
          <div>
            <div class="kpi-subtitle">Vigentes</div>
            <div id="kpiVigentes" class="kpi-number small">108</div>
          </div>
          <div>
            <div class="kpi-subtitle">Antigüedad prom.</div>
            <div id="kpiAntiguedad" class="kpi-number small">5,2 años</div>
          </div>
          <div>
            <div class="kpi-subtitle">Movimientos recientes</div>
            <div id="kpiMovimientos" class="kpi-number small">12</div>
          </div>
        </div>
      </div>

      <div class="line-mini">
        <div class="mini-title">Horas contratadas vs. horas efectivamente registradas</div>
        <div class="sparkline">
          <div style="--h:60%"></div>
          <div style="--h:72%"></div>
          <div style="--h:65%"></div>
          <div style="--h:80%"></div>
          <div style="--h:75%"></div>
        </div>
      </div>
    </div>
  </section>

  <!-- NUEVO: Detalle de Contrato / Perfil del Funcionario -->
  <section class="card-dashboard">
    <header class="card-head">
      <h6 class="m-0">Detalle de Contrato / Perfil del Funcionario</h6>
    </header>

    <div class="perfil-grid">
      <div class="perfil-left">
        <div class="avatar">
          <img id="fotoFuncionario" src="https://via.placeholder.com/160x160.png?text=Foto" alt="Foto funcionario">
        </div>
        <div class="perfil-nombre" id="nombreFuncionario">Juan Pérez</div>
        <div class="chips">
          <span class="chip" id="chipTipoContrato">Reemplazo</span>
          <span class="chip info" id="chipCentroCosto">Centro Costo: Docente</span>
          <span class="chip soft" id="chipIdCargo">id_cargo: 203</span>
        </div>
      </div>

      <div class="perfil-right">
        <div class="info-grid">
          <div>
            <div class="info-label">Fecha de Ingreso</div>
            <div class="info-value" id="fecIngreso">01/03/2023</div>
          </div>
          <div>
            <div class="info-label">Fecha Firma Contrato</div>
            <div class="info-value" id="fecFirma">01/03/2023</div>
          </div>
          <div>
            <div class="info-label">Sueldo</div>
            <div class="info-value" id="sueldo">$1.200.000</div>
          </div>
          <div>
            <div class="info-label">Tipo Contrato</div>
            <div class="info-value" id="tipoContratoText">Reemplazo</div>
          </div>
        </div>

        <div class="asignaturas">
          <div class="info-label mb-2">Asignaturas que imparte</div>
          <div id="listaAsignaturas" class="asig-wrap">
            <!-- chips de asignaturas (múltiples) -->
            <span class="asig">Matemática</span>
            <span class="asig">Física</span>
            <span class="asig">Jefatura 2°B</span>
          </div>
        </div>
      </div>
    </div>
  </section>

</div>
