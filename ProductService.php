<?php
/**
 * Servidor SOAP - Catálogo de Productos
 * Implementa todas las operaciones CRUD y búsquedas especializadas
 */

// Cargar NuSOAP
require_once __DIR__ . '/vendor/econea/nusoap/src/nusoap.php';

// Cargar modelos
require_once __DIR__ . '/models/product.php';
require_once __DIR__ . '/models/category.php';

// Configuración del servidor SOAP
$namespace = "ProductServiceSOAP";
$server = new soap_server();
$server->configureWSDL("ProductService", $namespace);

// ============================================
// DEFINICIÓN DE TIPOS
// ============================================

// Tipo Product
$server->wsdl->addComplexType(
    'Product',
    'complexType',
    'struct',
    'all',
    '',
    array(
        'nombre' => array('name' => 'nombre', 'type' => 'xsd:string'),
        'marca' => array('name' => 'marca', 'type' => 'xsd:string'),
        'categoria_id' => array('name' => 'categoria_id', 'type' => 'xsd:int'),
        'precio' => array('name' => 'precio', 'type' => 'xsd:decimal'),
        'cantidad' => array('name' => 'cantidad', 'type' => 'xsd:int'),
        'descripcion' => array('name' => 'descripcion', 'type' => 'xsd:string')
    )
);

// Tipo ProductInfo (para respuestas de listado)
$server->wsdl->addComplexType(
    'ProductInfo',
    'complexType',
    'struct',
    'all',
    '',
    array(
        'id' => array('name' => 'id', 'type' => 'xsd:int'),
        'nombre' => array('name' => 'nombre', 'type' => 'xsd:string'),
        'marca' => array('name' => 'marca', 'type' => 'xsd:string'),
        'categoria_id' => array('name' => 'categoria_id', 'type' => 'xsd:int'),
        'categoria_nombre' => array('name' => 'categoria_nombre', 'type' => 'xsd:string'),
        'precio' => array('name' => 'precio', 'type' => 'xsd:decimal'),
        'cantidad' => array('name' => 'cantidad', 'type' => 'xsd:int'),
        'descripcion' => array('name' => 'descripcion', 'type' => 'xsd:string')
    )
);

// Array de ProductInfo
$server->wsdl->addComplexType(
    'ProductArray',
    'complexType',
    'array',
    '',
    'SOAP-ENC:Array',
    array(),
    array(
        array('ref' => 'SOAP-ENC:arrayType', 'wsdl:arrayType' => 'tns:ProductInfo[]')
    ),
    'tns:ProductInfo'
);

// Tipo Response (respuesta genérica)
$server->wsdl->addComplexType(
    'Response',
    'complexType',
    'struct',
    'all',
    '',
    array(
        'success' => array('name' => 'success', 'type' => 'xsd:boolean'),
        'message' => array('name' => 'message', 'type' => 'xsd:string'),
        'id' => array('name' => 'id', 'type' => 'xsd:int')
    )
);

// Tipo ListResponse (respuesta de listados)
$server->wsdl->addComplexType(
    'ListResponse',
    'complexType',
    'struct',
    'all',
    '',
    array(
        'success' => array('name' => 'success', 'type' => 'xsd:boolean'),
        'message' => array('name' => 'message', 'type' => 'xsd:string'),
        'data' => array('name' => 'data', 'type' => 'tns:ProductArray')
    )
);

// Tipo Category
$server->wsdl->addComplexType(
    'Category',
    'complexType',
    'struct',
    'all',
    '',
    array(
        'id' => array('name' => 'id', 'type' => 'xsd:int'),
        'nombre' => array('name' => 'nombre', 'type' => 'xsd:string'),
        'estado' => array('name' => 'estado', 'type' => 'xsd:string')
    )
);

// Array de Category
$server->wsdl->addComplexType(
    'CategoryArray',
    'complexType',
    'array',
    '',
    'SOAP-ENC:Array',
    array(),
    array(
        array('ref' => 'SOAP-ENC:arrayType', 'wsdl:arrayType' => 'tns:Category[]')
    ),
    'tns:Category'
);

// ============================================
// REGISTRO DE SERVICIOS - PRODUCTOS
// ============================================

// 1. Insertar Producto (Historia 1)
$server->register(
    'InsertProduct',
    array('product' => 'tns:Product'),
    array('return' => 'tns:Response'),
    $namespace,
    false,
    'rpc',
    'encoded',
    'Insertar un nuevo producto en el catálogo'
);

// 2. Listar Productos (Historia 1)
$server->register(
    'ListProducts',
    array(),
    array('return' => 'tns:ListResponse'),
    $namespace,
    false,
    'rpc',
    'encoded',
    'Listar todos los productos no eliminados'
);

// 3. Actualizar Producto (Historia 1)
$server->register(
    'UpdateProduct',
    array(
        'id' => 'xsd:int',
        'product' => 'tns:Product'
    ),
    array('return' => 'tns:Response'),
    $namespace,
    false,
    'rpc',
    'encoded',
    'Actualizar un producto existente'
);

// 4. Eliminar Producto (Historia 1)
$server->register(
    'DeleteProduct',
    array('id' => 'xsd:int'),
    array('return' => 'tns:Response'),
    $namespace,
    false,
    'rpc',
    'encoded',
    'Eliminar un producto (borrado lógico)'
);

// 5. Buscar por Categoría (Historia 3)
$server->register(
    'FindProductsByCategory',
    array('categoria_id' => 'xsd:int'),
    array('return' => 'tns:ListResponse'),
    $namespace,
    false,
    'rpc',
    'encoded',
    'Buscar productos por categoría'
);

// 6. Buscar por Nombre (Historia 4)
$server->register(
    'FindProductsByName',
    array('nombre' => 'xsd:string'),
    array('return' => 'tns:ListResponse'),
    $namespace,
    false,
    'rpc',
    'encoded',
    'Buscar productos por nombre'
);

// 7. Buscar por Rango de Precio (Historia 5)
$server->register(
    'FindProductsByPriceRange',
    array(
        'precio_min' => 'xsd:decimal',
        'precio_max' => 'xsd:decimal'
    ),
    array('return' => 'tns:ListResponse'),
    $namespace,
    false,
    'rpc',
    'encoded',
    'Buscar productos por rango de precio'
);

// ============================================
// REGISTRO DE SERVICIOS - CATEGORÍAS
// ============================================

// 8. Listar Categorías (Historia 2)
$server->register(
    'ListCategories',
    array(),
    array('return' => 'tns:CategoryArray'),
    $namespace,
    false,
    'rpc',
    'encoded',
    'Listar todas las categorías'
);

// 9. Actualizar Estado de Categoría (Historia 2)
$server->register(
    'UpdateCategoryStatus',
    array(
        'id' => 'xsd:int',
        'estado' => 'xsd:string'
    ),
    array('return' => 'tns:Response'),
    $namespace,
    false,
    'rpc',
    'encoded',
    'Actualizar el estado de una categoría'
);

// ============================================
// IMPLEMENTACIÓN DE FUNCIONES
// ============================================

/**
 * Insertar un nuevo producto
 * @param array $product Datos del producto
 * @return array Respuesta con resultado de la operación
 */
function InsertProduct($product) {
    try {
        $productModel = new Product();
        $result = $productModel->insert($product);
        
        return array(
            'success' => $result['success'],
            'message' => $result['message'],
            'id' => isset($result['id']) ? $result['id'] : 0
        );
    } catch (Exception $e) {
        return array(
            'success' => false,
            'message' => 'Error: ' . $e->getMessage(),
            'id' => 0
        );
    }
}

/**
 * Listar todos los productos no eliminados
 * @return array Lista de productos
 */
function ListProducts() {
    try {
        $productModel = new Product();
        $result = $productModel->listAll();
        
        return array(
            'success' => $result['success'],
            'message' => isset($result['message']) ? $result['message'] : '',
            'data' => isset($result['data']) ? $result['data'] : array()
        );
    } catch (Exception $e) {
        return array(
            'success' => false,
            'message' => 'Error: ' . $e->getMessage(),
            'data' => array()
        );
    }
}

/**
 * Actualizar un producto existente
 * @param int $id ID del producto
 * @param array $product Nuevos datos del producto
 * @return array Respuesta con resultado de la operación
 */
function UpdateProduct($id, $product) {
    try {
        $productModel = new Product();
        $result = $productModel->update($id, $product);
        
        return array(
            'success' => $result['success'],
            'message' => $result['message'],
            'id' => $id
        );
    } catch (Exception $e) {
        return array(
            'success' => false,
            'message' => 'Error: ' . $e->getMessage(),
            'id' => $id
        );
    }
}

/**
 * Eliminar un producto (borrado lógico)
 * @param int $id ID del producto
 * @return array Respuesta con resultado de la operación
 */
function DeleteProduct($id) {
    try {
        $productModel = new Product();
        $result = $productModel->delete($id);
        
        return array(
            'success' => $result['success'],
            'message' => $result['message'],
            'id' => $id
        );
    } catch (Exception $e) {
        return array(
            'success' => false,
            'message' => 'Error: ' . $e->getMessage(),
            'id' => $id
        );
    }
}

// ---- LÓGICA FALTANTE AÑADIDA ----

/**
 * Buscar productos por categoría (Historia 3)
 * CUMPLE: Historia 3 - Funcionalidad que permita buscar productos de una categoría
 */
function FindProductsByCategory($categoria_id) {
    try {
        $productModel = new Product();
        //Buscar productos que corresponden a una categoría 
        $result = $productModel->findByCategory($categoria_id);
        
        // El modelo valida:
        // - Criterio: "Cuando la categoría esté activa listar los productos"
        // - Criterio: "En caso de no estar activa retornar que no hay productos asociados"
        return array(
            'success' => $result['success'],
            'message' => isset($result['message']) ? $result['message'] : '',
            'data' => isset($result['data']) ? $result['data'] : array()
        );
    } catch (Exception $e) {
        return array(
            'success' => false,
            'message' => 'Error: ' . $e->getMessage(),
            'data' => array()
        );
    }
}

/**
 * Buscar productos por nombre (Historia 4)
 * Funcionalidad de consultar un producto por el nombre
 * @param string $nombre Nombre a buscar
 * @return array Productos encontrados
 */
function FindProductsByName($nombre) {
    try {
        $productModel = new Product();
        //Consultar producto por nombre
        $result = $productModel->findByName($nombre);
        
        return array(
            'success' => $result['success'],
            'message' => isset($result['message']) ? $result['message'] : '',
            'data' => isset($result['data']) ? $result['data'] : array()
        );
    } catch (Exception $e) {
        return array(
            'success' => false,
            'message' => 'Error: ' . $e->getMessage(),
            'data' => array()
        );
    }
}

/**
 * Buscar productos por rango de precio (Historia 5)
 * Listar productos en un rango de valor determinado
 * @param float $precio_min Precio mínimo del rango
 * @param float $precio_max Precio máximo del rango
 * @return array Lista de productos en el rango
 */
function FindProductsByPriceRange($precio_min, $precio_max) {
    try {
        $productModel = new Product();
        //Listar productos en rango de valor
        $result = $productModel->findByPriceRange($precio_min, $precio_max);
        
        return array(
            'success' => $result['success'],
            'message' => isset($result['message']) ? $result['message'] : '',
            'data' => isset($result['data']) ? $result['data'] : array()
        );
    } catch (Exception $e) {
        return array(
            'success' => false,
            'message' => 'Error: ' . $e->getMessage(),
            'data' => array()
        );
    }
}

/**
 * Listar todas las categorías (Historia 2)
 * Módulo que permita clasificar los diferentes productos
 * nombre y estado (Activo e Inactivo)
 * @return array Lista de categorías con nombre y estado
 */
function ListCategories() {
    try {
        $categoryModel = new Category();
        // Obtener clasificación de productos
        $result = $categoryModel->listAll();
        
        if ($result['success']) {
            // Devuelve array con: id, nombre, estado
            return $result['data'];
        } else {
            return array();
        }
    } catch (Exception $e) {
        return array();
    }
}

/**
 * Actualizar estado de categoría (Historia 2)
 * PERMITE: Activar o Inactivar categorías según necesidad
 * @param int $id ID de la categoría
 * @param string $estado Nuevo estado (Activo/Inactivo)
 * @return array Resultado de la operación
 */
function UpdateCategoryStatus($id, $estado) {
    try {
        $categoryModel = new Category();
        // Actualizar estado de clasificación
        $result = $categoryModel->updateStatus($id, $estado);
        
        return array(
            'success' => $result['success'],
            'message' => $result['message'],
            'id' => $id
        );
    } catch (Exception $e) {
        return array(
            'success' => false,
            'message' => 'Error: ' . $e->getMessage(),
            'id' => $id
        );
    }
}
// ============================================
// PROCESAMIENTO DE LA SOLICITUD
// ============================================
$POST_DATA = file_get_contents('php://input');
$server->service($POST_DATA);
exit();

?>