<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Selector de Agencia</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

<style>
body{ padding:16px; background:#f7f9fc; }
.card{ border-radius:12px; box-shadow:0 8px 20px rgba(16,24,40,.08); border:1px solid #e5e7eb; }
.table thead th{ white-space:nowrap; background:#0a1c3a; color:#fff; border-color:#0a1c3a; }
td.num, th.num{ text-align:right; }
.badge-filter{ font-size:.85rem; }
#loading{ display:none; }
</style>
</head>
<body>

<?php

$html  = "";
$html .= "<div id='NumFase1' class='mb-3'>";
$html .= "  <div class='form-row align-items-end'>";
$html .= "    <div class='form-group col-md-1'></div>";
$html .= "    <div class='form-group col-md-3'>";
$html .= "      <h4 class='mb-2'>&nbsp;&nbsp;Agencia</h4>";
$html .= "      <select id='idsuc' name='idsuc' class='form-control' onchange='BuscaSuc(this.value)'></select>";
$html .= "    </div>";
$html .= "  </div>";
$html .= "</div>";
echo $html;
?>


<input type="hidden" id="usersel" value="<?php echo isset($_GET['user']) ? htmlspecialchars($_GET['user'], ENT_QUOTES, 'UTF-8') : '';?>">


<div class="card mb-3">
  <div class="card-body">
    <div class="form-row">
      <div class="form-group col-md-3">
        <label for="desde">Desde</label>
        <input type="date" id="desde" class="form-control">
      </div>
      <div class="form-group col-md-3">
        <label for="hasta">Hasta</label>
        <input type="date" id="hasta" class="form-control">
      </div>
      <div class="form-group col-md-3">
        <label>&nbsp;</label>
        <button id="btnBuscar" class="btn btn-primary btn-block" onclick="buscarVentas()">
          <i class="fa fa-search"></i> Buscar
        </button>
      </div>
    </div>
    <div id="filtrosInfo" class="text-muted small"></div>
  </div>
</div>


<div id="loading" class="alert alert-info"><i class="fa fa-spinner fa-spin"></i> Cargando...</div>
<div id="resultados"></div>

<script>

function money(n){ n = Number(n||0); return n.toLocaleString('es-MX',{minimumFractionDigits:2, maximumFractionDigits:2}); }
function fmtDate(d){
  if(!d) return '';
  if(typeof d === 'string') return d.substring(0,10);
  try { return new Date(d).toISOString().substring(0,10); } catch(e){ return ''; }
}
function setDefaultDates(){
  const now = new Date();
  const firstThisMonth = new Date(now.getFullYear(), now.getMonth(), 1);
  const lastPrevMonth  = new Date(firstThisMonth - 1);
  const firstPrevMonth = new Date(lastPrevMonth.getFullYear(), lastPrevMonth.getMonth(), 1);
  const pad = n => (n<10?'0':'')+n;
  const d1 = `${firstPrevMonth.getFullYear()}-${pad(firstPrevMonth.getMonth()+1)}-${pad(firstPrevMonth.getDate())}`;
  const d2 = `${lastPrevMonth.getFullYear()}-${pad(lastPrevMonth.getMonth()+1)}-${pad(lastPrevMonth.getDate())}`;
  $('#desde').val(d1);
  $('#hasta').val(d2);
}

function listasuc() {
  var usuariolog = $("#usersel").val() || '';
  $.ajax({
    url: 'http://108.161.134.109/PHP/AdminUser/Sucursales.php',
    type: "POST",
    data: { Ussel: usuariolog },
    dataType: "json",
    success: function(resp) {
      var $sel = $('#idsuc');
      $sel.empty();
      $sel.append('<option value="" selected disabled>Selecciona una agencia...</option>');

      const data = Array.isArray(resp) ? resp : [];
      const seen = new Set();

      data.forEach(function(item){
        if (!item || !item.Agencia) return;

        const agRaw = String(item.Agencia || '').trim();
        if (!agRaw) return;


        const key = agRaw.toUpperCase();

        if (seen.has(key)) return;

        seen.add(key);

        const rfc   = String(item.RFC || '').trim().replace(/"/g,'&quot;');
        const razon = String(item.RazonSocial || '').trim().replace(/"/g,'&quot;');
        const pp    = (item.pp !== undefined && item.pp !== null) ? item.pp : '';

        $sel.append(
          '<option value="' + agRaw.replace(/"/g,'&quot;') + '" ' +
          'data-rfc="' + rfc + '" data-razon="' + razon + '" data-pp="' + pp + '">' +
          agRaw + '</option>'
        );
      });

      if ($sel.children('option').length === 1) {
        $sel.find('option:first').text('(sin agencias para el usuario)');
      }
    },
    error: function(xhr, status, err) {
      console.log('Error', status, err);
      $('#idsuc').html('<option value="">(error al cargar agencias)</option>');
    }
  });
}

function BuscaSuc(){  }

function buscarVentas(){
  var ag = $('#idsuc').val();
  var desde = $('#desde').val();
  var hasta = $('#hasta').val();

  if(!ag){ alert('Selecciona una agencia.'); return; }
  if(!desde || !hasta){ alert('Selecciona el rango de fechas.'); return; }

  $('#loading').show();
  $('#resultados').empty();

  $('#filtrosInfo').html('Agencia: <b>'+ag+'</b> · Rango: <b>'+desde+'</b> a <b>'+hasta+'</b>');

  $.ajax({
    url: 'Busca.php',
    type: 'POST',
    dataType: 'json',
    data: { agencia: ag, desde: desde, hasta: hasta },
    success: function(rows){
      $('#loading').hide();
      if(!Array.isArray(rows) || rows.length===0){
        $('#resultados').html('<div class="alert alert-warning mb-0">Sin resultados.</div>');
        return;
      }
      renderTabla(rows);
    },
    error: function(xhr, status, err){
      $('#loading').hide();
      console.log('Error', status, err, xhr?.responseText);
      $('#resultados').html('<div class="alert alert-danger mb-0">Error al consultar datos.</div>');
    }
  });
}

function renderTabla(rows){
  let totIVA=0, totVenta=0, totPagos=0, totPend=0;

  let html  = '<div class="card"><div class="card-body">';
  html += '<div class="table-responsive">';
  html += '<table class="table table-sm table-striped table-hover table-bordered">';
  html += '<thead><tr>';
  html += '<th>Fecha/Ultimo Pago</th><th>Carline</th><th>Tipo venta</th><th>VIN</th><th>Factura</th><th>Cliente</th>';
  html += '<th class="num">Subtotal</th><th class="num">IVA</th><th class="num">Venta (c/IVA)</th>';
  html += '<th>Fecha Venta</th><th class="num">Pagos</th><th class="num">Pendiente</th><th>Último Pago</th>';
  html += '</tr></thead><tbody>';

  rows.forEach(r=>{
    const fechaFac = fmtDate(r.Fecha_Factura);
    const carline  = r.Carline || '';
    const tipov    = r.Tipo_venta || '';
    const vin      = r.vin || '';
    const factura  = r.Factura || '';
    const cliente  = r.Cliente || '';
    const subtotal = Number(r.Subtotal||0);
    const iva      = Number(r.ventaiva||0);
    const venta    = Number(r.venta||0);
    const fechaVen = fmtDate(r.FechaVenta);
    const pagos    = Number(r.pagos||0);
    const pend     = Number(r.pendiente||0);
    const ultPago  = fmtDate(r.fechaultimopago);

    totIVA   += iva;
    totVenta += venta;
    totPagos += pagos;
    totPend  += pend;

    html += '<tr>';
    html += '<td>'+fechaFac+'</td>';
    html += '<td>'+carline+'</td>';
    html += '<td>'+tipov+'</td>';
    html += '<td>'+vin+'</td>';
    html += '<td>'+factura+'</td>';
    html += '<td>'+cliente+'</td>';
    html += '<td class="num">$'+money(subtotal)+'</td>';
    html += '<td class="num">$'+money(iva)+'</td>';
    html += '<td class="num">$'+money(venta)+'</td>';
    html += '<td>'+fechaVen+'</td>';
    html += '<td class="num">$'+money(pagos)+'</td>';
    html += '<td class="num">$'+money(pend)+'</td>';
    html += '<td>'+ultPago+'</td>';
    html += '</tr>';
  });

  html += '</tbody>';
  html += '<tfoot><tr>';
  html += '<th colspan="6" class="text-right">Totales</th>';
  html += '<th class="num"></th>';
  html += '<th class="num">$'+money(totIVA)+'</th>';
  html += '<th class="num">$'+money(totVenta)+'</th>';
  html += '<th></th>';
  html += '<th class="num">$'+money(totPagos)+'</th>';
  html += '<th class="num">$'+money(totPend)+'</th>';
  html += '<th></th>';
  html += '</tr></tfoot>';

  html += '</table></div></div></div>';

  $('#resultados').html(html);
}

$(function(){
  setDefaultDates();
  listasuc();
});
</script>

</body>
</html>
