<?php
namespace Model\Ut_rag;
use usualtool\Lib\Data;
class Log{
    private static bool $ipChecked=false;
    public static function ClientIP(): string{
        $xff=trim((string)($_SERVER["HTTP_X_FORWARDED_FOR"] ?? ""));
        if($xff!==""){
            $first=trim(explode(",",$xff)[0]);
            if($first!=="") return mb_substr($first,0,100);
        }
        $real=trim((string)($_SERVER["HTTP_X_REAL_IP"] ?? ""));
        if($real!=="") return mb_substr($real,0,100);
        $remote=trim((string)($_SERVER["REMOTE_ADDR"] ?? ""));
        return $remote!=="" ? mb_substr($remote,0,100) : "unknown";
    }
    private static function EnsureIpColumn(): void{
        if(self::$ipChecked) return;
        self::$ipChecked=true;
        try{
            Data::RunSql("ALTER TABLE `cms_rag_log` ADD COLUMN `ip` varchar(100) DEFAULT ''");
        }catch(\Throwable $e){
        }
    }
    public function Add(string $question,string $answer,string $sources="",string $ip=""): void{
        self::EnsureIpColumn();
        Data::InsertData("cms_rag_log",array(
            "question"=>$question,
            "answer"=>$answer,
            "sources"=>mb_substr($sources,0,500),
            "ip"=>$ip!=="" ? mb_substr($ip,0,100) : self::ClientIP(),
            "addtime"=>date("Y-m-d H:i:s")
        ));
    }
    public function Mine(string $ip,int $limit=50): array{
        self::EnsureIpColumn();
        $limit=max(1,min(100,$limit));
        $res=Data::RunYu(
            "select question,max(addtime) as t,count(*) as n from `cms_rag_log` where ip=? group by question,substr(addtime,1,10) order by t desc limit ".$limit,
            array($ip)
        );
        $rows=$res["querydata"] ?? array();
        $items=array();
        foreach($rows as $row){
            $items[]=array("q"=>(string)$row["question"],"t"=>(string)$row["t"],"n"=>(int)$row["n"]);
        }
        return $items;
    }
    public function Detail(string $ip,string $question): ?array{
        self::EnsureIpColumn();
        $res=Data::QueryData("cms_rag_log","question,answer,sources,addtime,ip","ip=? and question=?","id desc","1",array($ip,$question));
        $row=$res["querydata"][0] ?? null;
        if(!$row) return null;
        return array(
            "q"=>(string)$row["question"],
            "a"=>(string)$row["answer"],
            "sources"=>(string)($row["sources"] ?? ""),
            "time"=>(string)($row["addtime"] ?? ""),
            "ip"=>(string)($row["ip"] ?? "")
        );
    }
}
