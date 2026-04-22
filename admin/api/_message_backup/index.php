<?php
require_once __DIR__ . '/../MessageController.php';

$controller = new MessageController();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// ID 추출: URL 경로에서 또는 쿼리 파라미터에서
$id = null;
if (isset($_GET['id'])) { 
    $id = (int)$_GET['id']; 
}
elseif (isset($_SERVER['PATH_INFO'])) {
    $pathInfo = $_SERVER['PATH_INFO'];
    if (preg_match('#/(\d+)$#', $pathInfo, $m)) { 
        $id = (int)$m[1]; 
    }
}
// REQUEST_URI에서도 시도
if (!$id && isset($_SERVER['REQUEST_URI'])) {
    if (preg_match('#/admin/api/messages/(\d+)#', $_SERVER['REQUEST_URI'], $m)) {
        $id = (int)$m[1];
    }
}

switch ($method) {
  case 'GET':
    if ($id) { $controller->getOne($id); }
    else { $controller->get(); }
    break;
  case 'POST':
    $controller->post();
    break;
  case 'PUT':
    $controller->put($id);
    break;
  case 'DELETE':
    $controller->delete($id);
    break;
  default:
    http_response_code(405);
    echo json_encode(['success'=>false,'message'=>'허용되지 않은 메서드']);
}
