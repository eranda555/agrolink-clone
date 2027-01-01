<?php
function profileRow(PDO $db,int $owner,string $role,bool $lock=false): array
{
    [$fields,$join]=match($role) {
        'farmer'=>[',p.address,p.district,p.description',' LEFT JOIN farmer_profiles p ON p.user_id=u.user_id'],
        'buyer'=>[',p.buyer_type,p.business_name,p.business_address',' LEFT JOIN buyer_profiles p ON p.user_id=u.user_id'],
        default=>['','']
    };
    $stmt=$db->prepare("SELECT u.full_name,u.email,u.phone,u.role,u.updated_at $fields FROM users u $join
        WHERE u.user_id=? AND u.role=? AND u.account_status='active'".($lock?' FOR UPDATE':''));
    $stmt->execute([$owner,$role]);
    $row=$stmt->fetch();
    if (!$row) throw new RuntimeException('Account unavailable.');
    $row['avatar']=avatarRevision($db,$owner,$lock);
    return $row;
}
function profileInput(string $field,int $limit): string
{
    $value=$_POST[$field] ?? '';
    if (!is_string($value) || !mb_check_encoding($value,'UTF-8') || mb_strlen($value)>$limit)
        throw new InvalidArgumentException('Check the length of your entries.');
    return trim($value);
}
function uploadedAvatar(): ?array
{
    $file=$_FILES['photo'] ?? null;
    if (!$file || $file['error']===UPLOAD_ERR_NO_FILE) return null;
    if ($file['error']!==UPLOAD_ERR_OK || $file['size']>3*1024*1024 || !is_uploaded_file($file['tmp_name']))
        throw new InvalidArgumentException('Choose a photo smaller than 3 MB.');
    $path=$file['tmp_name'];
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);
    $image=@getimagesize($path);
    $types=['image/jpeg'=>['jpg','jpeg'],'image/png'=>['png'],'image/webp'=>['webp']];
    if (!isset($types[$mime]) || !in_array(strtolower(pathinfo($file['name'],PATHINFO_EXTENSION)),$types[$mime],true)
        || !$image || $image['mime']!==$mime || $image[0]*$image[1]>24000000)
        throw new InvalidArgumentException('Choose a valid JPEG, PNG or WebP photo up to 24 megapixels.');
    return [$mime,file_get_contents($path)];
}

$profile=profileRow($db,$owner,$role);
$version=hash('sha256',serialize($profile));
$canUpload=$profile['avatar']!==null;
$notice=$_SESSION['profile_notice'] ?? '';
unset($_SESSION['profile_notice']);
if ($_SERVER['REQUEST_METHOD']!=='POST') return;
verifyForm();
try {
    foreach (['full_name'=>150,'email'=>150,'phone'=>20] as $field=>$max) $profile[$field]=profileInput($field,$max);
    if (!$profile['full_name'] || !filter_var($profile['email'],FILTER_VALIDATE_EMAIL) || strlen($profile['email'])>150)
        throw new InvalidArgumentException('Enter your name and a valid email address.');
    if ($profile['phone']!=='' && !preg_match('/^\+?[0-9][0-9 ()-]{5,19}$/D',$profile['phone']))
        throw new InvalidArgumentException('Check your phone number.');
    if ($role==='buyer') {
        $type=$profile['buyer_type']=profileInput('buyer_type',16);
        $name=$profile['business_name']=$type==='business'?profileInput('business_name',150):'';
        $address=$profile['business_address']=$type==='business'?profileInput('business_address',255):'';
        if (!in_array($type,['business','individual'],true) || ($type==='business' && !$name))
            throw new InvalidArgumentException('Choose a buyer type and provide a name for a business account.');
    } elseif ($role==='farmer') {
        foreach (['district'=>100,'address'=>255,'description'=>2000] as $field=>$max) $profile[$field]=profileInput($field,$max);
    }
    $photo=uploadedAvatar();
    $remove=($_POST['remove'] ?? '')==='1';
    if (($photo || $remove) && !$canUpload) throw new InvalidArgumentException('Photo storage is not available yet.');
    if ($photo && $remove) throw new InvalidArgumentException('Choose either a replacement photo or Remove photo.');
    $db->beginTransaction();
    $before=profileRow($db,$owner,$role,true);
    if (!hash_equals(hash('sha256',serialize($before)),profileInput('version',64))) {
        $db->rollBack();
        http_response_code(409);
        $profile=$before;
        $version=hash('sha256',serialize($profile));
        $error='Your profile changed elsewhere. Review the latest details before saving again.';
        return;
    }
    if ($profile['email']!==$before['email']) {
        $check=$db->prepare('SELECT password_hash FROM users WHERE user_id=?');
        $check->execute([$owner]);
        if (!is_string($_POST['password'] ?? null) || !password_verify($_POST['password'],$check->fetchColumn()))
            throw new InvalidArgumentException('Enter your current password to change your email address.');
        if (accountTable($db,'password_resets')) $db->prepare('DELETE FROM password_resets WHERE user_id=?')->execute([$owner]);
    }
    $db->prepare('UPDATE users SET full_name=?,email=?,phone=? WHERE user_id=? AND role=?')
       ->execute([$profile['full_name'],$profile['email'],$profile['phone'] ?: null,$owner,$role]);
    if ($role==='buyer') {
        $db->prepare('INSERT INTO buyer_profiles(user_id,buyer_type,business_name,business_address) VALUES (?,?,?,?)
            ON DUPLICATE KEY UPDATE buyer_type=?,business_name=?,business_address=?')
            ->execute([$owner,$type,$name ?: null,$address ?: null,$type,$name ?: null,$address ?: null]);
    } elseif ($role==='farmer') {
        $values=[$profile['district'] ?: null,$profile['address'] ?: null,$profile['description'] ?: null];
        $db->prepare('INSERT INTO farmer_profiles(user_id,district,address,description) VALUES (?,?,?,?)
            ON DUPLICATE KEY UPDATE district=?,address=?,description=?')->execute([$owner,...$values,...$values]);
    }
    if ($remove || $photo) $db->prepare('DELETE FROM user_avatars WHERE user_id=?')->execute([$owner]);
    if ($photo) $db->prepare('INSERT INTO user_avatars(user_id,mime_type,image_data,revision) VALUES (?,?,?,?)')
        ->execute([$owner,...$photo,bin2hex(random_bytes(16))]);
    $db->commit();
    $_SESSION['profile_notice']='Profile saved.';
    header('Location: profile.php',true,303);
    exit;
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    $error=$e instanceof InvalidArgumentException?$e->getMessage():'We couldn’t save your profile. Check your details and try again.';
}
