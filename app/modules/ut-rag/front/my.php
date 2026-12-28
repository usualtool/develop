<?php
namespace Controller\Ut_rag\Front;
use Model\Ut_rag\Log as LogModel;
class My{
    public function __call($name,$args){
        $this->index();
    }
    public function index(){
        header('Content-Type: application/json;charset=utf-8');
        $ip=LogModel::ClientIP();
        $limit=max(1,min(100,intval($_GET["limit"] ?? 50)));
        $items=(new LogModel())->Mine($ip,$limit);
        echo json_encode(array("ip"=>$ip,"items"=>$items),JSON_UNESCAPED_UNICODE);
    }
}
