<?php
require('../fpdf182/fpdf.php');
include_once("../config/c_conexion.php");

class PDF extends FPDF {
    // Cabecera de página
    function Header() {
        // Logo (comentado si no existe)
        // $this->Image('../public/img/logo.png', 10, 8, 30);
        // Arial bold 15
        $this->SetFont('Arial', 'B', 15);
        // Movernos a la derecha
        $this->Cell(80);
        // Título
        $this->Cell(30, 10, 'NatuClean - Sistema de Ventas', 0, 0, 'C');
        // Salto de línea
        $this->Ln(20);
    }

    // Pie de página
    function Footer() {
        // Posición: a 1,5 cm del final
        $this->SetY(-15);
        // Arial italic 8
        $this->SetFont('Arial', 'I', 8);
        // Numero de pagina
        $this->Cell(0, 10, 'Pagina ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
}

// Clase PDF extendida con funciones de gráficos
class ReporteConGraficos extends FPDF {
    // Cabecera de página
    function Header() {
        $this->SetFont('Arial', 'B', 15);
        $this->Cell(80);
        $this->Cell(30, 10, 'NatuClean - Sistema de Ventas', 0, 0, 'C');
        $this->Ln(20);
    }

    // Pie de página
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Pagina ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }

    // Función para dibujar gráfico de barras
    function graficoBarras($datos, $x, $y, $ancho, $alto, $titulo = '') {
        if (empty($datos)) return;
        
        // Titulo del grafico
        if ($titulo) {
            $this->SetXY($x, $y - 10);
            $this->SetFont('Arial', 'B', 12);
            $this->Cell($ancho, 10, utf8_decode($titulo), 0, 0, 'C');
        }
        
        // Encontrar valor máximo
        $max_valor = max(array_column($datos, 'valor'));
        if ($max_valor == 0) $max_valor = 1;
        
        // Configuracion
        $num_barras = count($datos);
        $ancho_barra = ($ancho - 40) / $num_barras * 0.8;
        $espacio = ($ancho - 40) / $num_barras * 0.2;
        
        // Dibujar ejes
        $this->SetDrawColor(0, 0, 0);
        $this->Line($x + 20, $y, $x + 20, $y + $alto - 20); // Eje Y
        $this->Line($x + 20, $y + $alto - 20, $x + $ancho, $y + $alto - 20); // Eje X
        
        // Dibujar barras
        $pos_x = $x + 25;
        foreach ($datos as $dato) {
            $altura_barra = ($dato['valor'] / $max_valor) * ($alto - 40);
            
            // Barra
            $this->SetFillColor(70, 130, 180);
            $this->Rect($pos_x, $y + $alto - 20 - $altura_barra, $ancho_barra, $altura_barra, 'F');
            
            // Etiqueta
            $this->SetXY($pos_x - 5, $y + $alto - 15);
            $this->SetFont('Arial', '', 8);
            $this->Cell($ancho_barra + 10, 5, utf8_decode($dato['etiqueta']), 0, 0, 'C');
            
            // Valor
            $this->SetXY($pos_x - 5, $y + $alto - 25 - $altura_barra);
            $this->SetFont('Arial', 'B', 8);
            $this->Cell($ancho_barra + 10, 5, '$' . number_format($dato['valor'], 0), 0, 0, 'C');
            
            $pos_x += $ancho_barra + $espacio;
        }
    }
    
    // Función para dibujar gráfico de pastel con diseño mejorado
    function graficoPastel($datos, $x, $y, $radio, $titulo = '') {
        if (empty($datos)) {
            $this->SetXY($x - $radio, $y);
            $this->SetFont('Arial', '', 10);
            $this->Cell($radio * 2, 10, 'No hay datos para mostrar', 0, 0, 'C');
            return;
        }
        
        // Paleta de colores moderna y atractiva
        $colores = [
            [52, 152, 219],   // Azul moderno
            [46, 204, 113],   // Verde esmeralda
            [155, 89, 182],   // Púrpura
            [241, 196, 15],   // Amarillo dorado
            [230, 126, 34],   // Naranja
            [231, 76, 60],    // Rojo coral
            [149, 165, 166],  // Gris azulado
            [26, 188, 156],   // Turquesa
            [142, 68, 173],   // Violeta
            [243, 156, 18]    // Naranja brillante
        ];
        
        // Titulo del grafico con estilo mejorado
        if ($titulo) {
            $this->SetXY($x - $radio - 10, $y - $radio - 20);
            $this->SetFont('Arial', 'B', 14);
            $this->SetTextColor(44, 62, 80);
            $this->Cell(($radio + 10) * 2, 12, utf8_decode($titulo), 0, 0, 'C');
        }
        
        // Calcular total
        $total = array_sum(array_column($datos, 'valor'));
        if ($total == 0) return;
        
        // Sombra del gráfico (efecto 3D)
        $this->SetFillColor(200, 200, 200);
        $this->SetDrawColor(200, 200, 200);
        $this->Circle($x + 2, $y + 2, $radio);
        
        // Dibujar círculo base principal
        $this->SetDrawColor(44, 62, 80);
        $this->SetLineWidth(2);
        $this->Circle($x, $y, $radio);
        
        // Dibujar líneas divisorias con colores y etiquetas mejoradas
        $angulo_acumulado = 0;
        $color_index = 0;
        
        foreach ($datos as $dato) {
            $porcentaje = ($dato['valor'] / $total);
            $angulo = $porcentaje * 360;
            
            // Establecer color del sector
            $color = $colores[$color_index % count($colores)];
            $this->SetDrawColor($color[0], $color[1], $color[2]);
            $this->SetLineWidth(3);
            
            // Dibujar línea desde el centro al borde con color
            $angulo_rad = deg2rad($angulo_acumulado);
            $borde_x = $x + $radio * cos($angulo_rad);
            $borde_y = $y + $radio * sin($angulo_rad);
            $this->Line($x, $y, $borde_x, $borde_y);
            
            // Agregar etiqueta de porcentaje en el sector si es lo suficientemente grande
            if ($porcentaje >= 0.08) { // 8% o más
                $angulo_medio = deg2rad($angulo_acumulado + $angulo / 2);
                $punto_x = $x + ($radio * 0.7) * cos($angulo_medio);
                $punto_y = $y + ($radio * 0.7) * sin($angulo_medio);
                
                $this->SetXY($punto_x - 8, $punto_y - 2);
                $this->SetFont('Arial', 'B', 9);
                $this->SetTextColor(255, 255, 255);
                $this->Cell(16, 4, round($porcentaje * 100, 1) . '%', 0, 0, 'C');
            }
            
            $angulo_acumulado += $angulo;
            $color_index++;
        }
        
        // Leyenda mejorada con colores
        $this->SetFont('Arial', 'B', 11);
        $this->SetTextColor(44, 62, 80);
        $this->SetXY($x + $radio + 15, $y - $radio - 5);
        $this->Cell(0, 8, 'Distribucion:', 0, 1);
        
        $leyenda_y = $y - $radio + 5;
        $color_index = 0;
        
        for ($i = 0; $i < count($datos); $i++) {
            $color = $colores[$color_index % count($colores)];
            
            // Rectángulo de color
            $this->SetFillColor($color[0], $color[1], $color[2]);
            $this->SetDrawColor(255, 255, 255);
            $this->Rect($x + $radio + 15, $leyenda_y + $i * 10, 6, 6, 'DF');
            
            // Texto de la leyenda
            $this->SetXY($x + $radio + 25, $leyenda_y + $i * 10);
            $this->SetFont('Arial', '', 10);
            $this->SetTextColor(44, 62, 80);
            $porcentaje = round(($datos[$i]['valor'] / $total) * 100, 1);
            $texto = utf8_decode($datos[$i]['etiqueta']) . ' (' . $porcentaje . '%)';
            $this->Cell(50, 6, $texto, 0, 0, 'L');
            
            $color_index++;
        }
        
        // Restablecer colores por defecto
        $this->SetTextColor(0, 0, 0);
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.2);
    }
    
    // Funcion auxiliar para dibujar circulo
    private function Circle($x, $y, $r) {
        // Aproximar circulo con lineas rectas
        $pasos = 36;
        $angulo_paso = 360 / $pasos;
        
        for ($i = 0; $i < $pasos; $i++) {
            $angulo1 = deg2rad($i * $angulo_paso);
            $angulo2 = deg2rad(($i + 1) * $angulo_paso);
            
            $x1 = $x + $r * cos($angulo1);
            $y1 = $y + $r * sin($angulo1);
            $x2 = $x + $r * cos($angulo2);
            $y2 = $y + $r * sin($angulo2);
            
            $this->Line($x1, $y1, $x2, $y2);
        }
    }
    


}

class Reportes {
    private $conexion;
    
    public function __construct($conexion) {
        $this->conexion = $conexion;
    }
    
    // Reporte de productos con gráficos
    public function generarReporteProductos($periodo = 'mensual', $fecha_inicio = null, $fecha_fin = null, $preview = false) {
        // Calcular fechas según el período si no se especifican
        if ($periodo != 'personalizado') {
            $fechas = $this->calcularFechasPorPeriodo($periodo);
            $fecha_inicio = $fechas['inicio'];
            $fecha_fin = $fechas['fin'];
        }
        
        $pdf = new ReporteConGraficos();
        $pdf->AliasNbPages();
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 12);
        
        // Titulo del reporte
        $titulo_periodo = $this->obtenerTituloPeriodo($periodo);
        $pdf->Cell(0, 10, 'REPORTE DE PRODUCTOS - ' . strtoupper($titulo_periodo), 0, 1, 'C');
        if ($fecha_inicio && $fecha_fin) {
            $pdf->SetFont('Arial', '', 10);
            $pdf->Cell(0, 10, 'Periodo: ' . date('d/m/Y', strtotime($fecha_inicio)) . ' - ' . date('d/m/Y', strtotime($fecha_fin)), 0, 1, 'C');
        }
        $pdf->Ln(5);
        
        // Cabecera de la tabla
        $pdf->SetFillColor(200, 220, 255);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(10, 7, 'ID', 1, 0, 'C', true);
        $pdf->Cell(60, 7, 'Nombre', 1, 0, 'C', true);
        $pdf->Cell(40, 7, 'Categoria', 1, 0, 'C', true);
        $pdf->Cell(25, 7, 'Precio', 1, 0, 'C', true);
        $pdf->Cell(20, 7, 'Stock', 1, 0, 'C', true);
        $pdf->Cell(35, 7, 'Estado', 1, 1, 'C', true);
        
        // Datos de la tabla
        $pdf->SetFont('Arial', '', 9);
        
        $sql = "SELECT p.id, p.nombre, c.nombre as categoria, p.precio, p.stock, p.activo 
                FROM tbl_productos p 
                LEFT JOIN tbl_categorias c ON p.categoria_id = c.id 
                ORDER BY p.id";
        $resultado = mysqli_query($this->conexion, $sql);
        
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $pdf->Cell(10, 6, $fila['id'], 1, 0, 'C');
            $pdf->Cell(60, 6, utf8_decode($fila['nombre']), 1, 0, 'L');
            $pdf->Cell(40, 6, utf8_decode($fila['categoria']), 1, 0, 'L');
            $pdf->Cell(25, 6, '$' . number_format($fila['precio'], 2), 1, 0, 'R');
            $pdf->Cell(20, 6, $fila['stock'], 1, 0, 'C');
            $pdf->Cell(35, 6, $fila['activo'] ? 'Activo' : 'Inactivo', 1, 1, 'C');
        }
        
        // Generar grafico de productos por categoria despues de la tabla
        $datos_categoria = $this->obtenerProductosPorCategoria();
        if (!empty($datos_categoria)) {
            $pdf->Ln(15);
            $pdf->graficoPastel($datos_categoria, 105, $pdf->GetY() + 50, 35, 'Distribucion de Productos por Categoria');
            $pdf->Ln(70);
        }
        
        // Fecha de generacion
        $pdf->Ln(10);
        $pdf->SetFont('Arial', 'I', 8);
        $pdf->Cell(0, 10, 'Fecha de generacion: ' . date('d/m/Y H:i:s'), 0, 1, 'R');
        
        $output_type = $preview ? 'I' : 'D';
        $pdf->Output($output_type, 'Reporte_Productos_' . $titulo_periodo . '_' . date('Y-m-d') . '.pdf');
    }
    
    // Reporte de ventas por período con gráficos
    public function generarReporteVentas($periodo, $fecha_inicio, $fecha_fin, $preview = false) {
        // Calcular fechas según el período si no se especifican
        if ($periodo != 'personalizado') {
            $fechas = $this->calcularFechasPorPeriodo($periodo);
            $fecha_inicio = $fechas['inicio'];
            $fecha_fin = $fechas['fin'];
        }
        
        $pdf = new ReporteConGraficos();
        $pdf->AliasNbPages();
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 12);
        
        // Titulo del reporte
        $titulo_periodo = $this->obtenerTituloPeriodo($periodo);
        $pdf->Cell(0, 10, 'REPORTE DE VENTAS - ' . strtoupper($titulo_periodo), 0, 1, 'C');
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(0, 10, 'Periodo: ' . date('d/m/Y', strtotime($fecha_inicio)) . ' - ' . date('d/m/Y', strtotime($fecha_fin)), 0, 1, 'C');
        $pdf->Ln(5);
        
        // Cabecera de la tabla
        $pdf->SetFillColor(200, 220, 255);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(15, 7, 'ID', 1, 0, 'C', true);
        $pdf->Cell(25, 7, 'Fecha', 1, 0, 'C', true);
        $pdf->Cell(50, 7, 'Cliente', 1, 0, 'C', true);
        $pdf->Cell(25, 7, 'Estado', 1, 0, 'C', true);
        $pdf->Cell(45, 7, 'Producto', 1, 0, 'C', true);
        $pdf->Cell(15, 7, 'Cant.', 1, 0, 'C', true);
        $pdf->Cell(25, 7, 'Total', 1, 1, 'C', true);
        
        // Datos de la tabla
        $pdf->SetFont('Arial', '', 9);
        
        $sql = "SELECT p.id, p.fecha_pedido, p.estado, p.total, 
                       u.nombre, u.apellido, 
                       pr.nombre as producto_nombre, d.cantidad,
                       d.subtotal
                FROM tbl_pedidos p 
                JOIN tbl_usuarios u ON p.usuario_id = u.id 
                JOIN tbl_detalles_pedido d ON p.id = d.pedido_id 
                JOIN tbl_productos pr ON d.producto_id = pr.id 
                WHERE p.fecha_pedido BETWEEN ? AND ? 
                ORDER BY p.fecha_pedido DESC, p.id";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        $total_general = 0;
        $pedido_actual = 0;
        
        while ($fila = $resultado->fetch_assoc()) {
            // Si es un nuevo pedido, mostrar la información del pedido
            if ($pedido_actual != $fila['id']) {
                $pedido_actual = $fila['id'];
                if ($fila['estado'] != 'cancelado') {
                    $total_general += $fila['total'];
                }
            }
            
            $pdf->Cell(15, 6, $fila['id'], 1, 0, 'C');
            $pdf->Cell(25, 6, date('d/m/Y', strtotime($fila['fecha_pedido'])), 1, 0, 'C');
            $pdf->Cell(50, 6, utf8_decode($fila['nombre'] . ' ' . $fila['apellido']), 1, 0, 'L');
            $pdf->Cell(25, 6, ucfirst($fila['estado']), 1, 0, 'C');
            $pdf->Cell(45, 6, utf8_decode($fila['producto_nombre']), 1, 0, 'L');
            $pdf->Cell(15, 6, $fila['cantidad'], 1, 0, 'C');
            $pdf->Cell(25, 6, '$' . number_format($fila['subtotal'], 2), 1, 1, 'R');
        }
        
        // Total general
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(175, 7, 'TOTAL GENERAL', 1, 0, 'R', true);
        $pdf->Cell(25, 7, '$' . number_format($total_general, 2), 1, 1, 'R', true);
        
        // Generar datos para graficos despues de la tabla
        $datos_grafico = $this->obtenerDatosGrafico($periodo, $fecha_inicio, $fecha_fin);
        
        // Dibujar grafico segun el periodo
        if (in_array($periodo, ['diario', 'semanal'])) {
            // Grafico de barras para periodos cortos
            $pdf->Ln(15);
            $pdf->graficoBarras($datos_grafico, 20, $pdf->GetY() + 10, 170, 80, 'Ventas por ' . ($periodo == 'diario' ? 'Dia' : 'Semana'));
            $pdf->Ln(90);
        } else {
            // Grafico de pastel para periodos largos (por categoria)
            $datos_categoria = $this->obtenerVentasPorCategoria($fecha_inicio, $fecha_fin);
            if (!empty($datos_categoria)) {
                $pdf->Ln(15);
                $pdf->graficoPastel($datos_categoria, 105, $pdf->GetY() + 50, 40, 'Ventas por Categoria');
                $pdf->Ln(90);
            }
        }
        
        // Fecha de generacion
        $pdf->Ln(10);
        $pdf->SetFont('Arial', 'I', 8);
        $pdf->Cell(0, 10, 'Fecha de generacion: ' . date('d/m/Y H:i:s'), 0, 1, 'R');
        
        $output_type = $preview ? 'I' : 'D';
        $pdf->Output($output_type, 'Reporte_Ventas_' . $titulo_periodo . '_' . date('Y-m-d') . '.pdf');
    }
    
    // Funcion auxiliar para calcular fechas segun el periodo
    private function calcularFechasPorPeriodo($periodo) {
        $hoy = date('Y-m-d');
        
        switch ($periodo) {
            case 'diario':
                return ['inicio' => $hoy, 'fin' => $hoy];
                
            case 'semanal':
                $inicio_semana = date('Y-m-d', strtotime('monday this week'));
                $fin_semana = date('Y-m-d', strtotime('sunday this week'));
                return ['inicio' => $inicio_semana, 'fin' => $fin_semana];
                
            case 'mensual':
                $inicio_mes = date('Y-m-01');
                $fin_mes = date('Y-m-t');
                return ['inicio' => $inicio_mes, 'fin' => $fin_mes];
                
            case 'anual':
                $inicio_ano = date('Y-01-01');
                $fin_ano = date('Y-12-31');
                return ['inicio' => $inicio_ano, 'fin' => $fin_ano];
                
            default:
                return ['inicio' => date('Y-m-01'), 'fin' => $hoy];
        }
    }
    
    // Funcion auxiliar para obtener titulo del periodo
    private function obtenerTituloPeriodo($periodo) {
        switch ($periodo) {
            case 'diario': return 'Diario';
            case 'semanal': return 'Semanal';
            case 'mensual': return 'Mensual';
            case 'anual': return 'Anual';
            case 'personalizado': return 'Personalizado';
            default: return 'Mensual';
        }
    }
    
    // Funcion para obtener datos del grafico segun el periodo
    private function obtenerDatosGrafico($periodo, $fecha_inicio, $fecha_fin) {
        $datos = [];
        
        if ($periodo == 'diario') {
            // Ventas por hora del día
            $sql = "SELECT HOUR(p.fecha_pedido) as hora, SUM(p.total) as total 
                    FROM tbl_pedidos p 
                    WHERE DATE(p.fecha_pedido) = ? AND p.estado != 'cancelado'
                    GROUP BY HOUR(p.fecha_pedido) 
                    ORDER BY hora";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bind_param("s", $fecha_inicio);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            while ($fila = $resultado->fetch_assoc()) {
                $datos[] = [
                    'etiqueta' => $fila['hora'] . ':00',
                    'valor' => floatval($fila['total'])
                ];
            }
            
        } elseif ($periodo == 'semanal') {
            // Ventas por día de la semana
            $sql = "SELECT DATE(p.fecha_pedido) as fecha, SUM(p.total) as total 
                    FROM tbl_pedidos p 
                    WHERE p.fecha_pedido BETWEEN ? AND ? AND p.estado != 'cancelado'
                    GROUP BY DATE(p.fecha_pedido) 
                    ORDER BY fecha";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            while ($fila = $resultado->fetch_assoc()) {
                $datos[] = [
                    'etiqueta' => date('D', strtotime($fila['fecha'])),
                    'valor' => floatval($fila['total'])
                ];
            }
        }
        
        return $datos;
    }
    
    // Funcion para obtener ventas por categoria
    private function obtenerVentasPorCategoria($fecha_inicio, $fecha_fin) {
        $sql = "SELECT c.nombre as categoria, SUM(d.subtotal) as total 
                FROM tbl_detalles_pedido d 
                JOIN tbl_productos pr ON d.producto_id = pr.id 
                JOIN tbl_categorias c ON pr.categoria_id = c.id 
                JOIN tbl_pedidos p ON d.pedido_id = p.id 
                WHERE p.fecha_pedido BETWEEN ? AND ? AND p.estado != 'cancelado'
                GROUP BY c.id, c.nombre 
                ORDER BY total DESC 
                LIMIT 8";
        
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        $datos = [];
        while ($fila = $resultado->fetch_assoc()) {
            $datos[] = [
                'etiqueta' => $fila['categoria'],
                'valor' => floatval($fila['total'])
            ];
        }
        
        return $datos;
    }
    
    // Funcion para obtener productos por categoria
    private function obtenerProductosPorCategoria() {
        $sql = "SELECT c.nombre as categoria, COUNT(p.id) as cantidad 
                FROM tbl_categorias c 
                LEFT JOIN tbl_productos p ON c.id = p.categoria_id AND p.activo = 1 
                GROUP BY c.id, c.nombre 
                HAVING cantidad > 0 
                ORDER BY cantidad DESC";
        
        $resultado = mysqli_query($this->conexion, $sql);
        $datos = [];
        
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $datos[] = [
                'etiqueta' => $fila['categoria'],
                'valor' => intval($fila['cantidad'])
            ];
        }
        
        return $datos;
    }
    
    // Funcion para obtener productos con stock bajo por categoria
    private function obtenerStockBajoPorCategoria() {
        $sql = "SELECT c.nombre as categoria, COUNT(p.id) as cantidad 
                FROM tbl_categorias c 
                LEFT JOIN tbl_productos p ON c.id = p.categoria_id 
                WHERE p.stock <= p.stock_minimo AND p.activo = 1 
                GROUP BY c.id, c.nombre 
                HAVING cantidad > 0 
                ORDER BY cantidad DESC";
        
        $resultado = mysqli_query($this->conexion, $sql);
        $datos = [];
        
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $datos[] = [
                'etiqueta' => $fila['categoria'],
                'valor' => intval($fila['cantidad'])
            ];
        }
        
        return $datos;
    }
    
    // Reporte de inventario con stock bajo con gráficos
    public function generarReporteStockBajo($periodo = 'mensual', $fecha_inicio = null, $fecha_fin = null, $preview = false) {
        // Calcular fechas según el período si no se especifican
        if ($periodo != 'personalizado') {
            $fechas = $this->calcularFechasPorPeriodo($periodo);
            $fecha_inicio = $fechas['inicio'];
            $fecha_fin = $fechas['fin'];
        }
        
        $pdf = new ReporteConGraficos();
        $pdf->AliasNbPages();
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 12);
        
        // Titulo del reporte
        $titulo_periodo = $this->obtenerTituloPeriodo($periodo);
        $pdf->Cell(0, 10, 'REPORTE DE PRODUCTOS CON STOCK BAJO - ' . strtoupper($titulo_periodo), 0, 1, 'C');
        if ($fecha_inicio && $fecha_fin) {
            $pdf->SetFont('Arial', '', 10);
            $pdf->Cell(0, 10, 'Periodo: ' . date('d/m/Y', strtotime($fecha_inicio)) . ' - ' . date('d/m/Y', strtotime($fecha_fin)), 0, 1, 'C');
        }
        $pdf->Ln(5);
        
        // Cabecera de la tabla
        $pdf->SetFillColor(200, 220, 255);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(10, 7, 'ID', 1, 0, 'C', true);
        $pdf->Cell(70, 7, 'Nombre', 1, 0, 'C', true);
        $pdf->Cell(40, 7, 'Categoria', 1, 0, 'C', true);
        $pdf->Cell(25, 7, 'Stock Actual', 1, 0, 'C', true);
        $pdf->Cell(25, 7, 'Stock Minimo', 1, 0, 'C', true);
        $pdf->Cell(20, 7, 'Faltante', 1, 1, 'C', true);
        
        // Datos de la tabla
        $pdf->SetFont('Arial', '', 9);
        
        $sql = "SELECT p.id, p.nombre, c.nombre as categoria, p.stock, p.stock_minimo 
                FROM tbl_productos p 
                LEFT JOIN tbl_categorias c ON p.categoria_id = c.id 
                WHERE p.stock <= p.stock_minimo AND p.activo = 1 
                ORDER BY (p.stock_minimo - p.stock) DESC";
        $resultado = mysqli_query($this->conexion, $sql);
        
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $faltante = $fila['stock_minimo'] - $fila['stock'];
            $faltante = $faltante > 0 ? $faltante : 0;
            
            $pdf->Cell(10, 6, $fila['id'], 1, 0, 'C');
            $pdf->Cell(70, 6, utf8_decode($fila['nombre']), 1, 0, 'L');
            $pdf->Cell(40, 6, utf8_decode($fila['categoria']), 1, 0, 'L');
            $pdf->Cell(25, 6, $fila['stock'], 1, 0, 'C');
            $pdf->Cell(25, 6, $fila['stock_minimo'], 1, 0, 'C');
            $pdf->Cell(20, 6, $faltante, 1, 1, 'C');
        }
        
        // Generar grafico de productos con stock bajo por categoria despues de la tabla
        $datos_stock_bajo = $this->obtenerStockBajoPorCategoria();
        if (!empty($datos_stock_bajo)) {
            $pdf->Ln(15);
            $pdf->graficoPastel($datos_stock_bajo, 105, $pdf->GetY() + 50, 35, 'Productos con Stock Bajo por Categoria');
            $pdf->Ln(70);
        }
        
        // Fecha de generacion
        $pdf->Ln(10);
        $pdf->SetFont('Arial', 'I', 8);
        $pdf->Cell(0, 10, 'Fecha de generacion: ' . date('d/m/Y H:i:s'), 0, 1, 'R');
        
        $output_type = $preview ? 'I' : 'D';
        $pdf->Output($output_type, 'Reporte_Stock_Bajo_' . $titulo_periodo . '_' . date('Y-m-d') . '.pdf');
    }
    
    // Reporte detallado de un pedido con gráficos
    public function generarReportePedido($pedido_id, $periodo = 'mensual', $fecha_inicio = null, $fecha_fin = null, $preview = false) {
        // Obtener informacion del pedido
        $sql = "SELECT p.*, u.nombre, u.apellido, u.email, u.telefono 
                FROM tbl_pedidos p 
                JOIN tbl_usuarios u ON p.usuario_id = u.id 
                WHERE p.id = ?";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("i", $pedido_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows === 0) {
            return false;
        }
        
        $pedido = $resultado->fetch_assoc();
        
        // Obtener detalles del pedido
        $sql = "SELECT d.*, p.nombre as producto_nombre 
                FROM tbl_detalles_pedido d 
                JOIN tbl_productos p ON d.producto_id = p.id 
                WHERE d.pedido_id = ?";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("i", $pedido_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $detalles = [];
        
        while ($fila = $resultado->fetch_assoc()) {
            $detalles[] = $fila;
        }
        
        // Generar PDF
        $pdf = new PDF();
        $pdf->AliasNbPages();
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 12);
        
        // Titulo del reporte
        $pdf->Cell(0, 10, 'DETALLE DE PEDIDO #' . $pedido_id, 0, 1, 'C');
        $pdf->Ln(5);
        
        // Informacion del pedido
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(40, 7, 'Fecha:', 0, 0);
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(60, 7, date('d/m/Y H:i', strtotime($pedido['fecha_pedido'])), 0, 0);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(40, 7, 'Estado:', 0, 0);
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(50, 7, ucfirst($pedido['estado']), 0, 1);
        
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(40, 7, 'Cliente:', 0, 0);
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(150, 7, utf8_decode($pedido['nombre'] . ' ' . $pedido['apellido']), 0, 1);
        
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(40, 7, 'Email:', 0, 0);
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(60, 7, $pedido['email'], 0, 0);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(40, 7, 'Telefono:', 0, 0);
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(50, 7, $pedido['telefono_contacto'], 0, 1);
        
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(40, 7, 'Direccion de envio:', 0, 0);
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(150, 7, utf8_decode($pedido['direccion_envio']), 0, 1);
        
        if (!empty($pedido['notas'])) {
            $pdf->SetFont('Arial', 'B', 10);
            $pdf->Cell(40, 7, 'Notas:', 0, 0);
            $pdf->SetFont('Arial', '', 10);
            $pdf->Cell(150, 7, utf8_decode($pedido['notas']), 0, 1);
        }
        
        $pdf->Ln(5);
        
        // Cabecera de la tabla de productos
        $pdf->SetFillColor(200, 220, 255);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(15, 7, 'ID', 1, 0, 'C', true);
        $pdf->Cell(90, 7, 'Producto', 1, 0, 'C', true);
        $pdf->Cell(25, 7, 'Cantidad', 1, 0, 'C', true);
        $pdf->Cell(30, 7, 'Precio Unit.', 1, 0, 'C', true);
        $pdf->Cell(30, 7, 'Subtotal', 1, 1, 'C', true);
        
        // Datos de la tabla
        $pdf->SetFont('Arial', '', 10);
        
        foreach ($detalles as $detalle) {
            $pdf->Cell(15, 6, $detalle['producto_id'], 1, 0, 'C');
            $pdf->Cell(90, 6, utf8_decode($detalle['producto_nombre']), 1, 0, 'L');
            $pdf->Cell(25, 6, $detalle['cantidad'], 1, 0, 'C');
            $pdf->Cell(30, 6, '$' . number_format($detalle['precio_unitario'], 2), 1, 0, 'R');
            $pdf->Cell(30, 6, '$' . number_format($detalle['subtotal'], 2), 1, 1, 'R');
        }
        
        // Total
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(160, 7, 'TOTAL', 1, 0, 'R', true);
        $pdf->Cell(30, 7, '$' . number_format($pedido['total'], 2), 1, 1, 'R', true);
        
        // Fecha de generacion
        $pdf->Ln(10);
        $pdf->SetFont('Arial', 'I', 8);
        $pdf->Cell(0, 10, 'Fecha de generacion: ' . date('d/m/Y H:i:s'), 0, 1, 'R');
        
        $output_type = $preview ? 'I' : 'D';
        $pdf->Output($output_type, 'Pedido_' . $pedido_id . '_' . date('Y-m-d') . '.pdf');
        return true;
    }
    
    // Reporte de usuarios registrados con gráficos
    public function generarReporteUsuarios($periodo = 'mensual', $fecha_inicio = null, $fecha_fin = null, $preview = false) {
        // Calcular fechas según el período si no se especifican
        if ($periodo != 'personalizado') {
            $fechas = $this->calcularFechasPorPeriodo($periodo);
            $fecha_inicio = $fechas['inicio'];
            $fecha_fin = $fechas['fin'];
        }
        
        $pdf = new ReporteConGraficos();
        $pdf->AliasNbPages();
        $pdf->AddPage();
        $pdf->SetFont('Arial', 'B', 12);
        
        // Titulo del reporte
        $titulo_periodo = $this->obtenerTituloPeriodo($periodo);
        $pdf->Cell(0, 10, 'REPORTE DE USUARIOS REGISTRADOS - ' . strtoupper($titulo_periodo), 0, 1, 'C');
        if ($fecha_inicio && $fecha_fin) {
            $pdf->SetFont('Arial', '', 10);
            $pdf->Cell(0, 10, 'Periodo: ' . date('d/m/Y', strtotime($fecha_inicio)) . ' - ' . date('d/m/Y', strtotime($fecha_fin)), 0, 1, 'C');
        }
        $pdf->Ln(5);
        
        // Cabecera de la tabla
        $pdf->SetFillColor(200, 220, 255);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(15, 7, 'ID', 1, 0, 'C', true);
        $pdf->Cell(45, 7, 'Nombre', 1, 0, 'C', true);
        $pdf->Cell(45, 7, 'Apellido', 1, 0, 'C', true);
        $pdf->Cell(50, 7, 'Email', 1, 0, 'C', true);
        $pdf->Cell(25, 7, 'Tipo', 1, 0, 'C', true);
        $pdf->Cell(10, 7, 'Estado', 1, 1, 'C', true);
        
        // Datos de la tabla
        $pdf->SetFont('Arial', '', 9);
        
        $sql = "SELECT id, nombre, apellido, email, tipo_usuario, activo, fecha_registro 
                FROM tbl_usuarios 
                WHERE fecha_registro BETWEEN ? AND ? 
                ORDER BY fecha_registro DESC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        $total_usuarios = 0;
        $usuarios_admin = 0;
        $usuarios_cliente = 0;
        $usuarios_activos = 0;
        $usuarios_inactivos = 0;
        
        while ($fila = $resultado->fetch_assoc()) {
            $total_usuarios++;
            
            // Contar por tipo
            if ($fila['tipo_usuario'] == 'admin') {
                $usuarios_admin++;
            } else {
                $usuarios_cliente++;
            }
            
            // Contar por estado
            if ($fila['activo'] == 1) {
                $usuarios_activos++;
            } else {
                $usuarios_inactivos++;
            }
            
            $pdf->Cell(15, 6, $fila['id'], 1, 0, 'C');
            $pdf->Cell(45, 6, utf8_decode($fila['nombre']), 1, 0, 'L');
            $pdf->Cell(45, 6, utf8_decode($fila['apellido']), 1, 0, 'L');
            $pdf->Cell(50, 6, $fila['email'], 1, 0, 'L');
            $pdf->Cell(25, 6, ucfirst($fila['tipo_usuario']), 1, 0, 'C');
            $pdf->Cell(10, 6, $fila['activo'] ? 'A' : 'I', 1, 1, 'C');
        }
        
        // Resumen estadistico
        $pdf->Ln(10);
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(0, 10, 'RESUMEN ESTADISTICO', 0, 1, 'C');
        $pdf->Ln(5);
        
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(50, 7, 'Total de usuarios:', 0, 0);
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(30, 7, $total_usuarios, 0, 1);
        
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(50, 7, 'Administradores:', 0, 0);
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(30, 7, $usuarios_admin, 0, 1);
        
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(50, 7, 'Clientes:', 0, 0);
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(30, 7, $usuarios_cliente, 0, 1);
        
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(50, 7, 'Usuarios activos:', 0, 0);
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(30, 7, $usuarios_activos, 0, 1);
        
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(50, 7, 'Usuarios inactivos:', 0, 0);
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell(30, 7, $usuarios_inactivos, 0, 1);
        
        // Generar graficos
        if ($total_usuarios > 0) {
            // Grafico por tipo de usuario
            $datos_tipo = [];
            if ($usuarios_admin > 0) {
                $datos_tipo[] = ['etiqueta' => 'Administradores', 'valor' => $usuarios_admin];
            }
            if ($usuarios_cliente > 0) {
                $datos_tipo[] = ['etiqueta' => 'Clientes', 'valor' => $usuarios_cliente];
            }
            
            if (!empty($datos_tipo)) {
                $pdf->Ln(15);
                $pdf->graficoPastel($datos_tipo, 70, $pdf->GetY() + 50, 35, 'Distribucion por Tipo de Usuario');
            }
            
            // Grafico por estado
            $datos_estado = [];
            if ($usuarios_activos > 0) {
                $datos_estado[] = ['etiqueta' => 'Activos', 'valor' => $usuarios_activos];
            }
            if ($usuarios_inactivos > 0) {
                $datos_estado[] = ['etiqueta' => 'Inactivos', 'valor' => $usuarios_inactivos];
            }
            
            if (!empty($datos_estado)) {
                $pdf->graficoPastel($datos_estado, 140, $pdf->GetY(), 35, 'Distribucion por Estado');
                $pdf->Ln(70);
            }
        }
        
        // Fecha de generacion
        $pdf->Ln(10);
        $pdf->SetFont('Arial', 'I', 8);
        $pdf->Cell(0, 10, 'Fecha de generacion: ' . date('d/m/Y H:i:s'), 0, 1, 'R');
        
        $output_type = $preview ? 'I' : 'D';
        $pdf->Output($output_type, 'Reporte_Usuarios_' . $titulo_periodo . '_' . date('Y-m-d') . '.pdf');
    }
}
?>