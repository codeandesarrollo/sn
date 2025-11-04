<?php
include_once($_SERVER['DOCUMENT_ROOT'] . "/PHP/ConexionBD/ConecDesa.php");


$agencia  = isset($_REQUEST['agencia'])  ? trim($_REQUEST['agencia'])  : 'FM';
$desde    = isset($_REQUEST['desde'])    ? trim($_REQUEST['desde'])    : '2025-09-01';
$hasta    = isset($_REQUEST['hasta'])    ? trim($_REQUEST['hasta'])    : '2025-09-30';
$minNeto  = isset($_REQUEST['min_neto']) ? (float)$_REQUEST['min_neto'] : 726358.8;

$query = "
SELECT *
FROM (
  SELECT
      ven.Fecha_Factura,
      ven.Carline,
      ven.Tipo_venta,
      ven.vin,
      ven.Factura,
      ven.Cliente,
      ven.Subtotal,
      (vis.Cargo - (vis.Cargo/1.16)) AS ventaiva,
      vis.Cargo AS venta,
      vis.FechaVenta,
      SUM(visp.abono) AS pagos,
      (vis.Cargo - SUM(visp.abono)) AS pendiente,
      (
        SELECT TOP 1 fpago.FechaDocto
        FROM PlanPiso.dbo.Visconcar AS fpago
        WHERE fpago.Docto = ven.Factura
        ORDER BY fpago.FechaOperacion DESC
      ) AS fechaultimopago
  FROM [Flosol_BI].[dbo].[BI_Ventas_Unidades] AS ven
  INNER JOIN PlanPiso.dbo.Visconcar AS vis
          ON vis.Docto = ven.Factura
         AND vis.ccp_tipodocto = 'FAC'
  INNER JOIN PlanPiso.dbo.Visconcar AS visp
          ON visp.Docto = ven.Factura
         AND visp.ccp_tipodocto <> 'FAC'
  WHERE ven.Agencia = ?
    AND ven.Estatus = 'I'
    AND (vis.Cargo/1.16) >= ?
  GROUP BY ven.Fecha_Factura, ven.Carline, ven.Tipo_venta, ven.vin, ven.Factura, ven.Cliente, ven.Subtotal, vis.Cargo, vis.FechaVenta
  HAVING (vis.Cargo - SUM(visp.abono)) = 0
) AS tabla
WHERE fechaultimopago BETWEEN ? AND ?
ORDER BY fechaultimopago DESC, Fecha_Factura DESC;
";


$params = [$agencia, $minNeto, $desde, $hasta];

/* Ejecuta */
$stmt = sqlsrv_query($connDes, $query, $params);
if ($stmt === false) {
  die(print_r(sqlsrv_errors(), true));
}


$result = [];
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {

  foreach (['Fecha_Factura','FechaVenta','fechaultimopago'] as $k) {
    if (isset($row[$k]) && $row[$k] instanceof DateTime) {
      $row[$k] = $row[$k]->format('Y-m-d');
    }
  }
  $result[] = $row;
}
sqlsrv_free_stmt($stmt);

header('Content-Type: application/json; charset=UTF-8');
echo json_encode($result, JSON_UNESCAPED_UNICODE);
