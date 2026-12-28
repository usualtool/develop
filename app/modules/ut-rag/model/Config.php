<?php
namespace Model\Ut_rag;
use usualtool\Lib\Data;
class Config{
    public function Get(): array{
        $row=Data::QueryData("cms_rag","","","","1")["querydata"][0] ?? array();
        return array(
            "id"=>(int)($row["id"] ?? 0),
            "api_base"=>(string)($row["api_base"] ?? ""),
            "api_key"=>(string)($row["api_key"] ?? ""),
            "embed_model"=>(string)($row["embed_model"] ?? ""),
            "chat_model"=>(string)($row["chat_model"] ?? ""),
            "dim"=>(int)($row["dim"] ?? 2048),
            "db_path"=>(string)($row["db_path"] ?? ""),
            "top_k"=>(int)($row["top_k"] ?? 5),
            "chunk_size"=>(int)($row["chunk_size"] ?? 512),
            "overlap"=>(int)($row["overlap"] ?? 64),
            "db_file"=>$this->DbFile($row ?? array())
        );
    }
    public function Save(array $post): bool{
        $data=array(
            "api_base"=>trim((string)($post["api_base"] ?? "")),
            "api_key"=>trim((string)($post["api_key"] ?? "")),
            "embed_model"=>trim((string)($post["embed_model"] ?? "")),
            "chat_model"=>trim((string)($post["chat_model"] ?? "")),
            "dim"=>max(2,intval($post["dim"] ?? 2048)),
            "top_k"=>max(1,intval($post["top_k"] ?? 5)),
            "chunk_size"=>max(64,intval($post["chunk_size"] ?? 512)),
            "overlap"=>max(0,intval($post["overlap"] ?? 64))
        );
        $row=Data::QueryData("cms_rag","","","","1")["querydata"][0] ?? array();
        if(empty($row["id"])){
            return (bool)Data::InsertData("cms_rag",$data);
        }
        return (bool)Data::UpdateData("cms_rag",$data,"id=?",array(intval($row["id"])));
    }
    public function DbFile(array $row=array()): string{
        $path=defined("UTF_ROOT") ? UTF_ROOT."/app/modules/ut-rag/db/kb.db" : "/www/wwwroot/app/modules/ut-rag/db/kb.db";
        return rtrim($path,"/");
    }
}
