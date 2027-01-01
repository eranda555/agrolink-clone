<?php
function notificationRows(PDO $db,int $owner,string $role,bool $onlyUnread,int $page): array
{
    $condition='n.user_id=?'.($onlyUnread?' AND n.is_read=0':'');
    $count=$db->prepare('SELECT COUNT(*) AS total,COALESCE(SUM(is_read=0),0) AS unread FROM notifications WHERE user_id=?');
    $count->execute([$owner]);
    $stats=$count->fetch();
    $unread=(int)$stats['unread'];
    $pages=max(1,(int)ceil(($onlyUnread?$unread:$stats['total'])/12));
    $page=min($pages,max(1,$page));
    $offset=($page-1)*12;
    // Notification metadata cannot grant access or supply an arbitrary destination.
    $target=match ($role) {
        'buyer'=>"CASE
            WHEN n.related_entity_type='order' AND EXISTS(SELECT 1 FROM orders o WHERE o.order_id=n.related_entity_id AND o.buyer_id=n.user_id) THEN 'order_detail'
            WHEN n.related_entity_type='request' AND EXISTS(SELECT 1 FROM procurement_requests r WHERE r.request_id=n.related_entity_id AND r.buyer_id=n.user_id) THEN 'request_detail'
            WHEN n.related_entity_type='procurement_offer' AND EXISTS(SELECT 1 FROM procurement_offers o JOIN procurement_requests r ON r.request_id=o.request_id WHERE o.offer_id=n.related_entity_id AND r.buyer_id=n.user_id) THEN 'offer_detail' END",
        'farmer'=>"CASE
            WHEN n.related_entity_type='order' AND EXISTS(SELECT 1 FROM orders o WHERE o.order_id=n.related_entity_id AND o.farmer_id=n.user_id) THEN 'farmer_order_detail'
            WHEN n.related_entity_type='request' AND EXISTS(SELECT 1 FROM procurement_offers o WHERE o.request_id=n.related_entity_id AND o.farmer_id=n.user_id) THEN 'farmer_request_detail'
            WHEN n.related_entity_type='funding_proposal' AND EXISTS(SELECT 1 FROM funding_proposals p WHERE p.proposal_id=n.related_entity_id AND p.farmer_id=n.user_id) THEN 'funding_proposal_detail'
            WHEN n.related_entity_type='funding_offer' AND EXISTS(SELECT 1 FROM funding_offers o JOIN funding_proposals p ON p.proposal_id=o.proposal_id WHERE o.funding_offer_id=n.related_entity_id AND p.farmer_id=n.user_id) THEN 'farmer_funding_offer_detail'
            WHEN n.related_entity_type='funding_agreement' AND EXISTS(SELECT 1 FROM funding_agreements a JOIN funding_offers o ON o.funding_offer_id=a.funding_offer_id JOIN funding_proposals p ON p.proposal_id=o.proposal_id WHERE a.agreement_id=n.related_entity_id AND p.farmer_id=n.user_id) THEN 'farmer_funding_agreement_detail' END",
        'investor'=>"CASE
            WHEN n.related_entity_type='funding_offer' AND EXISTS(SELECT 1 FROM funding_offers o WHERE o.funding_offer_id=n.related_entity_id AND o.investor_id=n.user_id) THEN 'investor_funding_offer_detail'
            WHEN n.related_entity_type='funding_agreement' THEN (SELECT IF(a.agreement_status='active' AND n.notification_type='project_update','project_progress','investor_funding_agreement_detail')
                FROM funding_agreements a JOIN funding_offers o ON o.funding_offer_id=a.funding_offer_id WHERE a.agreement_id=n.related_entity_id AND o.investor_id=n.user_id) END",
        'administrator'=>"CASE
            WHEN n.related_entity_type='order' AND EXISTS(SELECT 1 FROM orders WHERE order_id=n.related_entity_id) THEN 'admin_order_detail'
            WHEN n.related_entity_type='product' AND EXISTS(SELECT 1 FROM products WHERE product_id=n.related_entity_id) THEN 'admin_listing_detail'
            WHEN n.related_entity_type='funding_proposal' AND EXISTS(SELECT 1 FROM funding_proposals WHERE proposal_id=n.related_entity_id AND proposal_status<>'draft') THEN 'admin_proposal_detail' END"
    };
    $query=$db->prepare("SELECT n.notification_id,n.title,n.message,n.created_at,n.is_read,n.related_entity_id,$target AS target
        FROM notifications n WHERE $condition ORDER BY n.created_at DESC,n.notification_id DESC LIMIT 12 OFFSET $offset");
    $query->execute([$owner]);
    $rows=$query->fetchAll();
    return compact('unread','pages','page','rows','onlyUnread');
}
function inbox(PDO $db,int $owner,string $role): array
{
    return notificationRows($db,$owner,$role,($_GET['filter'] ?? '')==='unread',filter_var($_GET['page'] ?? 1,FILTER_VALIDATE_INT) ?: 1);
}
