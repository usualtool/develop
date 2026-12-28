<?php
namespace Model\Ut_rag;
use usualtool\Lib\Data;
class Whitelist{
    private static bool $tableChecked=false;
    public static function EnsureTable(): void{
        if(self::$tableChecked) return;
        self::$tableChecked=true;
        try{
            Data::RunSql("CREATE TABLE IF NOT EXISTS `cms_rag_white` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip` varchar(100) NOT NULL DEFAULT '',
  `note` varchar(200) DEFAULT '',
  `addtime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ip` (`ip`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4");
        }catch(\Throwable $e){
        }
    }
    public static function All(): array{
        self::EnsureTable();
        $res=Data::RunYu("select ip,note,addtime from `cms_rag_white` order by id");
        $rows=$res["querydata"] ?? array();
        $items=array();
        foreach($rows as $row){
            $items[]=array(
                "ip"=>(string)$row["ip"],
                "note"=>(string)($row["note"] ?? ""),
                "addtime"=>(string)($row["addtime"] ?? "")
            );
        }
        return $items;
    }
    public static function Mode(): string{
        return count(self::All())>0 ? "restricted" : "open";
    }
    public static function Add(string $ip,string $note=""): bool{
        self::EnsureTable();
        $ip=trim($ip);
        if($ip==="" || mb_strlen($ip)>100) return false;
        $res=Data::RunYu("select id from `cms_rag_white` where ip=?",array($ip));
        if(!empty($res["querydata"])) return false;
        return (bool)Data::InsertData("cms_rag_white",array(
            "ip"=>$ip,
            "note"=>mb_substr(trim($note),0,200),
            "addtime"=>date("Y-m-d H:i:s")
        ));
    }
    public static function Remove(string $ip): void{
        self::EnsureTable();
        Data::DelData("cms_rag_white","ip=?",array(trim($ip)));
    }
    public static function Allowed(string $ip): bool{
        $items=self::All();
        if(!$items) return true;
        foreach($items as $item){
            if($item["ip"]===$ip) return true;
        }
        return false;
    }
}
