<?php
$tabs=['orders'=>['Orders','orders','order_status'],'marketplace'=>['Marketplace','products','approval_status'],
    'funding'=>['Funding','funding_proposals','proposal_status']];
if ($subscriptions) $tabs['subscriptions']=['Subscriptions (simulated)','user_subscriptions','subscription_status'];
$tab=isset($tabs[adminText('tab')])?adminText('tab'):'orders';
[$reportName,$table,$status]=$tabs[$tab];
$args=[];
$range=adminDates('created_at',$args);
$breakdown=aq("SELECT $status AS state,COUNT(*) AS records FROM $table WHERE 1=1 $range GROUP BY $status ORDER BY records DESC,state",$args)->fetchAll();
$total=array_sum(array_column($breakdown,'records'));
$format=adminText('download');
if ($format==='') return;
if (!in_array($format,['csv','xml'],true)) adminFail('Unsupported download.');
header("Content-Disposition: attachment; filename=agrolink-$tab.$format");
if ($format==='csv') {
    header('Content-Type: text/csv; charset=utf-8');
    $out=fopen('php://output','w');
    $csv=static function(array $row) use ($out) {
        fputcsv($out,array_map(static fn($v)=>preg_match('/^\s*[=+@-]/',(string)$v)?"'".$v:$v,$row),',','"','');
    };
    $csv(['Report','From','To','Status','Records']);
    foreach ($breakdown as $entry) $csv([$reportName,adminText('from'),adminText('to'),$entry['state'],$entry['records']]);
    fclose($out);
} else {
    header('Content-Type: application/xml; charset=utf-8');
    $doc=new DOMDocument('1.0','UTF-8');
    $report=$doc->appendChild($doc->createElement('report'));
    foreach (['name'=>$reportName,'from'=>adminText('from'),'to'=>adminText('to'),'total'=>$total] as $key=>$value)
        $report->setAttribute($key,(string)$value);
    foreach ($breakdown as $entry) {
        $group=$report->appendChild($doc->createElement('group'));
        $group->setAttribute('status',$entry['state']);
        $group->setAttribute('records',(string)$entry['records']);
    }
    echo $doc->saveXML();
}
exit;
