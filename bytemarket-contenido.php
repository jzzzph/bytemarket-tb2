<?php
/**
 * Carga el contenido inicial de ByteMarket Perú en un WordPress ya instalado.
 *
 * Uso (en el servidor):  sudo php bytemarket-contenido.php /var/www/html
 *
 * - Activa el tema ByteMarket y los enlaces permanentes /%postname%/
 * - Crea las categorías, los productos y las páginas (Inicio, Ofertas Cyber, Nosotros, Contacto, Estado)
 * - Se puede ejecutar más de una vez: no duplica lo que ya existe.
 * - Solo se ejecuta UNA vez por sitio (desde una VM): todas las VMs comparten la misma BD.
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( "Ejecutar solo desde la terminal.\n" );
}

$raiz = rtrim( $argv[1] ?? '/var/www/html', '/' );
if ( ! file_exists( "$raiz/wp-load.php" ) ) {
	exit( "No se encontró WordPress en $raiz\n" );
}
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
require "$raiz/wp-load.php";

switch_theme( 'bytemarket' );
update_option( 'permalink_structure', '/%postname%/' );
update_option( 'blogdescription', 'Tecnología para estudiar, trabajar y jugar' );
update_option( 'timezone_string', 'America/Lima' );
update_option( 'date_format', 'd/m/Y' );
update_option( 'blog_public', '0' ); // sitio académico: no indexar en buscadores

// Si el tema recién se activó, sus funciones aún no están cargadas en esta ejecución:
// se cargan aquí y se registran los tipos de contenido (producto, categorías, consultas).
if ( ! function_exists( 'bm_producto' ) ) {
	require get_template_directory() . '/functions.php';
	do_action( 'init' );
}

/* ---------- Categorías ---------- */
$categorias = array(
	'laptops'     => array( 'Laptops', 'Equipos para estudiar, trabajar y jugar.' ),
	'celulares'   => array( 'Celulares', 'Smartphones libres con garantía.' ),
	'monitores'   => array( 'Monitores', 'Pantallas para oficina y gaming.' ),
	'audio'       => array( 'Audio', 'Audífonos y parlantes inalámbricos.' ),
	'componentes' => array( 'Componentes de PC', 'Almacenamiento, memoria y tarjetas de video.' ),
	'gaming'      => array( 'Gaming', 'Teclados, mouse y accesorios.' ),
);
foreach ( $categorias as $slug => $c ) {
	if ( ! term_exists( $slug, 'categoria_producto' ) ) {
		wp_insert_term( $c[0], 'categoria_producto', array( 'slug' => $slug, 'description' => $c[1] ) );
	}
}

/* ---------- Productos (precios ficticios, en soles) ---------- */
$productos = array(
	array( 'Laptop Lenovo IdeaPad Slim 3 15"', 'laptops', 2899, 2299, 7, true,
		"Procesador: AMD Ryzen 5 7530U (6 núcleos)\nMemoria RAM: 16 GB DDR4\nAlmacenamiento: SSD NVMe 512 GB\nPantalla: 15,6\" Full HD IPS\nSistema operativo: Windows 11 Home\nPeso: 1,6 kg",
		'Ligera y con batería para todo el día. Ideal para la universidad y el trabajo remoto.' ),
	array( 'Laptop ASUS Vivobook 14', 'laptops', 2599, 2149, 15, false,
		"Procesador: Intel Core i5-1335U\nMemoria RAM: 8 GB DDR4\nAlmacenamiento: SSD NVMe 512 GB\nPantalla: 14\" Full HD\nSistema operativo: Windows 11 Home",
		'Compacta y rápida para ofimática, clases virtuales y programación.' ),
	array( 'Laptop gamer HP Victus 15', 'laptops', 5499, 4699, 4, false,
		"Procesador: AMD Ryzen 7 7840HS\nTarjeta de video: NVIDIA GeForce RTX 4060 8 GB\nMemoria RAM: 16 GB DDR5\nAlmacenamiento: SSD NVMe 1 TB\nPantalla: 15,6\" Full HD 144 Hz",
		'Potencia para jugar en alta calidad y para edición de video.' ),
	array( 'Celular Samsung Galaxy A55 5G 256 GB', 'celulares', 1799, 1399, 22, false,
		"Procesador: Exynos 1480\nMemoria RAM: 8 GB\nAlmacenamiento: 256 GB\nPantalla: 6,6\" Super AMOLED 120 Hz\nBatería: 5000 mAh",
		'Pantalla fluida, buena cámara y resistencia al agua.' ),
	array( 'Celular Xiaomi Redmi Note 14 Pro 256 GB', 'celulares', 1399, 1099, 30, false,
		"Procesador: MediaTek Dimensity 7300 Ultra\nMemoria RAM: 8 GB\nAlmacenamiento: 256 GB\nPantalla: 6,67\" AMOLED 120 Hz\nBatería: 5110 mAh",
		'Mucho almacenamiento y carga rápida a buen precio.' ),
	array( 'Monitor LG UltraGear 27" 180 Hz', 'monitores', 999, 799, 12, false,
		"Panel: IPS 27\" Full HD\nFrecuencia: 180 Hz\nTiempo de respuesta: 1 ms\nConexiones: HDMI, DisplayPort",
		'Imagen fluida para juegos competitivos.' ),
	array( 'Monitor Samsung 24" Full HD', 'monitores', 549, 0, 18, false,
		"Panel: IPS 24\" Full HD\nFrecuencia: 75 Hz\nConexiones: HDMI, VGA",
		'Monitor de oficina con bordes delgados.' ),
	array( 'Audífonos Sony WH-CH720N', 'audio', 549, 399, 25, false,
		"Tipo: Over-ear inalámbricos\nCancelación de ruido: Sí\nBatería: hasta 35 h\nConexión: Bluetooth 5.2",
		'Livianos y con cancelación de ruido para estudiar sin distracciones.' ),
	array( 'Parlante JBL Flip 6', 'audio', 599, 449, 14, false,
		"Potencia: 30 W\nResistencia: IP67 (agua y polvo)\nBatería: hasta 12 h\nConexión: Bluetooth 5.1",
		'Sonido potente y resistente al agua.' ),
	array( 'SSD Kingston NV3 1 TB NVMe', 'componentes', 329, 249, 40, false,
		"Interfaz: PCIe 4.0 x4 NVMe\nFormato: M.2 2280\nLectura: hasta 6000 MB/s\nEscritura: hasta 4000 MB/s",
		'Acelera el arranque del sistema y la carga de programas.' ),
	array( 'Memoria Corsair Vengeance 32 GB DDR5 6000 MHz', 'componentes', 549, 469, 10, false,
		"Capacidad: 32 GB (2 x 16 GB)\nTipo: DDR5\nVelocidad: 6000 MHz\nLatencia: CL36",
		'Kit de doble canal para equipos de gaming y diseño.' ),
	array( 'Tarjeta de video GeForce RTX 4060 8 GB', 'componentes', 1499, 1299, 6, false,
		"GPU: NVIDIA GeForce RTX 4060\nMemoria: 8 GB GDDR6\nSalidas: HDMI 2.1, 3 x DisplayPort\nConsumo: 115 W",
		'Juega en 1080p con trazado de rayos y DLSS.' ),
	array( 'Teclado mecánico Redragon Kumara K552', 'gaming', 199, 149, 35, false,
		"Formato: TKL (sin teclado numérico)\nSwitches: mecánicos rojos\nIluminación: RGB\nConexión: USB",
		'Compacto y resistente, con teclas mecánicas.' ),
	array( 'Mouse Logitech G203', 'gaming', 119, 0, 50, false,
		"Sensor: óptico hasta 8000 DPI\nBotones: 6 programables\nIluminación: RGB\nConexión: USB",
		'Preciso y liviano para juegos y uso diario.' ),
);

$creados = 0;
foreach ( $productos as $p ) {
	list( $titulo, $cat, $normal, $cyber, $stock, $destacado, $specs, $texto ) = $p;
	if ( get_page_by_path( sanitize_title( $titulo ), OBJECT, 'producto' ) ) {
		continue;
	}
	$id = wp_insert_post( array(
		'post_type'    => 'producto',
		'post_status'  => 'publish',
		'post_title'   => $titulo,
		'post_name'    => sanitize_title( $titulo ),
		'post_content' => '<!-- wp:paragraph --><p>' . esc_html( $texto ) . '</p><!-- /wp:paragraph -->',
		'post_excerpt' => $texto,
	) );
	if ( $id && ! is_wp_error( $id ) ) {
		wp_set_object_terms( $id, $cat, 'categoria_producto' );
		update_post_meta( $id, 'precio_normal', $normal );
		update_post_meta( $id, 'precio_cyber', $cyber ? $cyber : '' );
		update_post_meta( $id, 'stock', $stock );
		update_post_meta( $id, 'specs', $specs );
		update_post_meta( $id, 'destacado', $destacado ? '1' : '' );
		$creados++;
	}
}

/* ---------- Páginas ---------- */
function bm_pagina( $slug, $titulo, $contenido ) {
	$existe = get_page_by_path( $slug );
	if ( $existe ) {
		return $existe->ID;
	}
	return wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_name'    => $slug,
		'post_title'   => $titulo,
		'post_content' => $contenido,
	) );
}

$p = function ( $t ) {
	return '<!-- wp:paragraph --><p>' . $t . '</p><!-- /wp:paragraph -->';
};

$inicio = bm_pagina( 'inicio', 'Inicio', '' );
bm_pagina( 'ofertas-cyber', 'Ofertas Cyber', $p( 'Todos los productos con precio rebajado durante la campaña, ordenados de mayor a menor descuento.' ) );
bm_pagina( 'contacto', 'Contacto', $p( 'Escríbenos para consultar stock, coordinar una entrega o pedir una cotización para tu empresa.' ) );
bm_pagina( 'estado', 'Estado del servicio', '' );
bm_pagina( 'nosotros', 'Nosotros',
	'<!-- wp:paragraph --><p>ByteMarket Perú es una tienda online de tecnología con base en Lima. Vendemos laptops, celulares, monitores, audio y componentes de PC a clientes de todo el país.</p><!-- /wp:paragraph -->'
	. '<!-- wp:heading --><h2 class="wp-block-heading">Por qué nuestra tienda necesita estar siempre en línea</h2><!-- /wp:heading -->'
	. '<!-- wp:paragraph --><p>Durante las campañas Cyber recibimos muchas más visitas que en un día normal. Por eso el sitio funciona con varios servidores en la nube detrás de un balanceador de carga: si uno falla, los demás siguen atendiendo y la tienda no se cae.</p><!-- /wp:paragraph -->'
	. '<!-- wp:paragraph --><p><em>ByteMarket Perú es una empresa ficticia creada para el trabajo final del curso Arquitectura de Computadoras y Sistemas Operativos de la UPC. Los precios y el stock son referenciales.</em></p><!-- /wp:paragraph -->'
);

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $inicio );

flush_rewrite_rules();

$total = count( get_posts( array( 'post_type' => 'producto', 'numberposts' => -1, 'fields' => 'ids' ) ) );
printf( "Listo: tema activo, %d productos nuevos, %d productos en total, páginas creadas.\n", $creados, $total );
