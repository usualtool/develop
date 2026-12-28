<?php
namespace Controller\Ut_rag\Front;
use Model\Ut_rag\Log as LogModel;
class Detail{
    public function __call($name,$args){
        $this->index();
    }
    public function index(){
        header('Content-Type: application/json;charset=utf-8');
        $q=trim((string)($_GET["q"] ?? ""));
        $ip=LogModel::ClientIP();
        if($q===""){
            http_response_code(400);
            echo json_encode(array("error"=>"缺少参数 q"),JSON_UNESCAPED_UNICODE);
            return;
        }
        $row=(new LogModel())->Detail($ip,$q);
        if(!$row){
            http_response_code(404);
            echo json_encode(array("error"=>"未找到该提问的回答"),JSON_UNESCAPED_UNICODE);
            return;
        }
        echo json_encode($row,JSON_UNESCAPED_UNICODE);
    }
}
