<?php
require_once __DIR__ . '/../models/Offer.php';
require_once __DIR__ . '/../models/BossAccount.php';

class SuperAdminController
{
    private PDO $db;

    public function __construct(?PDO $db=null)
    {
        $this->db=$db ?? Database::getInstance()->getConnection();
    }

    private function logAction(string $action,string $description): void
    {
        $stmt=$this->db->prepare("INSERT INTO activity_logs (user_id,action,description,ip_address) VALUES (?,?,?,?)");
        $stmt->execute([(int)Session::get('user_id',0),$action,$description,(string)($_SERVER['REMOTE_ADDR']??'')]);
    }

    private function render(string $view,array $data=[]): void
    {
        extract($data);
        require_once __DIR__ . '/../../views/superadmin/layout.php';
        require __DIR__ . '/../../views/superadmin/'.$view.'.php';
    }

    private function csrf(): void
    {
        if (!hash_equals(csrf_token(),(string)($_POST['csrf_token']??''))) {
            http_response_code(403);
            exit('Session invalide.');
        }
    }

    private function flash(string $type,string $message): void
    {
        $_SESSION['_superadmin_flash']=['type'=>$type,'message'=>$message];
    }

    public function dashboard(): void
    {
        $stats=[
            'bosses'=>(int)$this->db->query("SELECT COUNT(*) FROM users WHERE role='boss'")->fetchColumn(),
            'active_bosses'=>(int)$this->db->query("SELECT COUNT(*) FROM users WHERE role='boss' AND is_active=1")->fetchColumn(),
            'offers'=>(int)$this->db->query("SELECT COUNT(*) FROM offers")->fetchColumn(),
            'active_offers'=>(int)$this->db->query("SELECT COUNT(*) FROM offers WHERE is_active=1")->fetchColumn(),
            'transactions'=>(int)$this->db->query("SELECT COUNT(*) FROM transactions")->fetchColumn(),
            'volume'=>(int)$this->db->query("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE status='success'")->fetchColumn(),
        ];
        $stmt=$this->db->query("SELECT t.reference,t.amount,t.status,t.created_at,u.name AS partner_name,b.name AS boss_name,o.name AS offer_name
            FROM transactions t JOIN users b ON b.id=t.boss_id LEFT JOIN users u ON u.id=t.partner_id
            LEFT JOIN offers o ON o.id=t.offer_id ORDER BY t.created_at DESC LIMIT 10");
        $recent=$stmt->fetchAll();
        $this->render('dashboard',compact('stats','recent'));
    }

    public function bosses(): void
    {
        if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
            $this->csrf();
            $bossId=filter_var($_POST['boss_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $action=(string)($_POST['action']??'');
            if (!$bossId) {
                $this->flash('error','Boss introuvable.');
                redirect('/superadmin/bosses.php');
            }
            if ($action==='toggle') {
                $stmt=$this->db->prepare("UPDATE users SET is_active=1-is_active WHERE id=? AND role='boss'");
                $stmt->execute([$bossId]);
                if (!$stmt->rowCount()) {
                    $this->flash('error','Le statut du Boss n’a pas pu être modifié.');
                } else {
                    $this->flash('success','Statut du compte Boss mis à jour.');
                    $this->logAction('boss.status.updated','Statut du compte Boss #'.$bossId.' modifié.');
                }
            } elseif ($action==='subscription') {
                $planId=filter_var($_POST['plan_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                $period=(string)($_POST['period']??'');
                $starts=$this->parseDate((string)($_POST['starts_at']??''));
                if (!$planId||!$starts||!in_array($period,['trial','weekly','monthly','quarterly','yearly'],true)) {
                    $this->flash('error','Vérifiez le plan, la période et la date de début.');
                    redirect('/superadmin/bosses.php');
                }
                $plan=$this->db->prepare("SELECT id,trial_days,price_trial,price_weekly,price_monthly,price_quarterly,price_yearly
                    FROM subscription_plans WHERE id=? AND is_active=1");
                $plan->execute([$planId]);
                $planRow=$plan->fetch();
                if (!$planRow) {
                    $this->flash('error','Ce plan n’est pas actif.');
                    redirect('/superadmin/bosses.php');
                }
                $boss=$this->db->prepare("SELECT id FROM users WHERE id=? AND role='boss'");
                $boss->execute([$bossId]);
                if (!$boss->fetchColumn()) {
                    $this->flash('error','Compte Boss introuvable.');
                    redirect('/superadmin/bosses.php');
                }
                $starts=$this->subscriptionStartTimestamp($starts);
                $startDate=new DateTimeImmutable($starts);
                $ends=$this->subscriptionEndDate($startDate,$period,(int)$planRow['trial_days']);
                $this->db->beginTransaction();
                try {
                    $bossLock=$this->db->prepare("SELECT id FROM users WHERE id=? AND role='boss' FOR UPDATE");
                    $bossLock->execute([$bossId]);
                    if (!$bossLock->fetchColumn()) {
                        throw new DomainException('Compte Boss introuvable.');
                    }
                    if ($period==='trial') {
                        $trialCheck=$this->db->prepare("SELECT id FROM subscriptions WHERE boss_id=? AND period='trial' LIMIT 1");
                        $trialCheck->execute([$bossId]);
                        if ($trialCheck->fetchColumn()) {
                            throw new DomainException('La période gratuite a déjà été attribuée à ce Boss.');
                        }
                    }
                    $stmt=$this->db->prepare("UPDATE subscriptions SET ends_at=?
                        WHERE boss_id=? AND status='active' AND starts_at<? AND ends_at>?");
                    $stmt->execute([$starts,$bossId,$starts,$starts]);
                    $stmt=$this->db->prepare("INSERT INTO subscriptions (boss_id,plan_id,period,starts_at,ends_at,status)
                                              VALUES (?,?,?,?,?,?)");
                    $stmt->execute([$bossId,$planId,$period,$starts,$ends,$ends>date('Y-m-d H:i:s')?'active':'expired']);
                    $this->db->commit();
                } catch (DomainException $e) {
                    if ($this->db->inTransaction()) $this->db->rollBack();
                    $this->flash('error',$e->getMessage());
                    redirect('/superadmin/bosses.php');
                } catch (Throwable $e) {
                    if ($this->db->inTransaction()) $this->db->rollBack();
                    throw $e;
                }
                $periodPrice=(int)$planRow['price_'.$period];
                $this->flash('success','Abonnement '.$period.' enregistré (tarif catalogue : '.formatMoney($periodPrice).'). Le paiement reste géré hors plateforme.');
                $this->logAction('subscription.created','Abonnement '.$period.' du Boss #'.$bossId.' affecté au plan #'.$planId.'.');
            } else {
                $this->flash('error','Action inconnue.');
            }
            redirect('/superadmin/bosses.php');
        }

        $plans=$this->db->query("SELECT id,name,price_trial,trial_days,price_weekly,price_monthly,price_quarterly,price_yearly
            FROM subscription_plans WHERE is_active=1 ORDER BY price_monthly,name")->fetchAll();
        $stmt=$this->db->query("SELECT u.id,u.name,u.email,u.phone,u.is_active,u.created_at,
                (SELECT p.name FROM subscriptions s JOIN subscription_plans p ON p.id=s.plan_id
                 WHERE s.boss_id=u.id ORDER BY s.ends_at DESC,s.id DESC LIMIT 1) AS plan_name,
                (SELECT s.status FROM subscriptions s WHERE s.boss_id=u.id ORDER BY s.ends_at DESC,s.id DESC LIMIT 1) AS subscription_status,
                (SELECT s.period FROM subscriptions s WHERE s.boss_id=u.id ORDER BY s.ends_at DESC,s.id DESC LIMIT 1) AS subscription_period,
                (SELECT s.starts_at FROM subscriptions s WHERE s.boss_id=u.id ORDER BY s.ends_at DESC,s.id DESC LIMIT 1) AS starts_at,
                (SELECT s.ends_at FROM subscriptions s WHERE s.boss_id=u.id ORDER BY s.ends_at DESC,s.id DESC LIMIT 1) AS ends_at,
                (SELECT COUNT(*) FROM transactions t WHERE t.boss_id=u.id) AS transaction_count,
                (SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.boss_id=u.id AND t.status='success') AS volume
            FROM users u WHERE u.role='boss' ORDER BY u.created_at DESC");
        $bosses=$stmt->fetchAll();
        $this->render('bosses',compact('bosses','plans'));
    }

    public function bossDetail(): void
    {
        $bossId=filter_var($_GET['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if (!$bossId) {
            http_response_code(404);
            exit('Compte Boss introuvable.');
        }
        $stmt=$this->db->prepare("SELECT u.*,
                (SELECT p.name FROM subscriptions s JOIN subscription_plans p ON p.id=s.plan_id
                 WHERE s.boss_id=u.id ORDER BY s.ends_at DESC,s.id DESC LIMIT 1) AS plan_name,
                (SELECT s.status FROM subscriptions s WHERE s.boss_id=u.id ORDER BY s.ends_at DESC,s.id DESC LIMIT 1) AS subscription_status,
                (SELECT s.ends_at FROM subscriptions s WHERE s.boss_id=u.id ORDER BY s.ends_at DESC,s.id DESC LIMIT 1) AS ends_at
            FROM users u WHERE u.id=? AND u.role='boss' LIMIT 1");
        $stmt->execute([$bossId]);
        $boss=$stmt->fetch();
        if (!$boss) {
            http_response_code(404);
            exit('Compte Boss introuvable.');
        }
        $stmt=$this->db->prepare("SELECT COUNT(*) AS transactions,
                SUM(status='success') AS successful_transactions,
                COALESCE(SUM(CASE WHEN status='success' THEN amount ELSE 0 END),0) AS volume
            FROM transactions WHERE boss_id=?");
        $stmt->execute([$bossId]);
        $stats=$stmt->fetch();
        $stmt=$this->db->prepare("SELECT id,name,email,phone,is_active,created_at FROM users
            WHERE boss_id=? AND role='partenaire' ORDER BY created_at DESC LIMIT 100");
        $stmt->execute([$bossId]);
        $partners=$stmt->fetchAll();
        $stmt=$this->db->prepare("SELECT t.reference,t.amount,t.status,t.created_at,p.name AS partner_name,o.name AS offer_name
            FROM transactions t LEFT JOIN users p ON p.id=t.partner_id LEFT JOIN offers o ON o.id=t.offer_id
            WHERE t.boss_id=? ORDER BY t.created_at DESC LIMIT 20");
        $stmt->execute([$bossId]);
        $recent=$stmt->fetchAll();
        $stmt=$this->db->prepare("SELECT s.*,p.name AS plan_name FROM subscriptions s
            JOIN subscription_plans p ON p.id=s.plan_id WHERE s.boss_id=? ORDER BY s.created_at DESC LIMIT 20");
        $stmt->execute([$bossId]);
        $subscriptions=$stmt->fetchAll();
        $this->render('boss-detail',compact('boss','stats','partners','recent','subscriptions'));
    }

    public function bossForm(): void
    {
        $bossId=filter_var($_GET['id']??$_POST['boss_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $boss=null;
        $plans=$this->db->query("SELECT id,code,name,trial_days,price_trial,price_weekly,price_monthly,price_quarterly,price_yearly
            FROM subscription_plans WHERE is_active=1 ORDER BY price_monthly,name")->fetchAll();
        if ($bossId) {
            $stmt=$this->db->prepare("SELECT id,name,email,phone,is_active FROM users WHERE id=? AND role='boss' LIMIT 1");
            $stmt->execute([$bossId]);
            $boss=$stmt->fetch();
            if (!$boss) {
                http_response_code(404);
                exit('Compte Boss introuvable.');
            }
        }
        if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
            $this->csrf();
            $name=trim((string)($_POST['name']??''));
            $login=trim((string)($_POST['email']??''));
            $phone=trim((string)($_POST['phone']??''));
            $password=(string)($_POST['password']??'');
            $active=isset($_POST['is_active']) && $_POST['is_active']==='1' ? 1 : 0;
            if ($name===''||strlen($name)>100||$login===''||strlen($login)>150||strlen($phone)>20
                ||(!$boss && strlen($password)<12)||($boss && $password!==''&&strlen($password)<12)) {
                $this->flash('error','Vérifiez le nom, l’identifiant, le téléphone et le mot de passe (12 caractères minimum).');
                redirect('/superadmin/boss/form.php'.($bossId?'?id='.$bossId:''));
            }
            $stmt=$this->db->prepare("SELECT id FROM users WHERE email=? AND id<>?");
            $stmt->execute([$login,$bossId??0]);
            if ($stmt->fetchColumn()) {
                $this->flash('error','Cet identifiant est déjà utilisé par un autre compte.');
                redirect('/superadmin/boss/form.php'.($bossId?'?id='.$bossId:''));
            }
            if ($boss) {
                if ($password!=='') {
                    $stmt=$this->db->prepare("UPDATE users SET name=?,email=?,phone=?,password=?,is_active=? WHERE id=? AND role='boss'");
                    $stmt->execute([$name,$login,$phone!==''?$phone:null,password_hash($password,PASSWORD_DEFAULT),$active,$bossId]);
                } else {
                    $stmt=$this->db->prepare("UPDATE users SET name=?,email=?,phone=?,is_active=? WHERE id=? AND role='boss'");
                    $stmt->execute([$name,$login,$phone!==''?$phone:null,$active,$bossId]);
                }
                $this->logAction('boss.updated','Compte Boss #'.$bossId.' modifié.');
                $this->flash('success','Compte Boss modifié.');
                redirect('/superadmin/boss/detail.php?id='.$bossId);
            }
            $initialPlanId=filter_var($_POST['plan_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $period=(string)($_POST['period']??'trial');
            $starts=$this->parseDate((string)($_POST['starts_at']??date('Y-m-d')));
            if (!$initialPlanId||!$starts||!in_array($period,['trial','weekly','monthly','quarterly','yearly'],true)) {
                $this->flash('error','Sélectionnez un plan actif, une période et une date de début.');
                redirect('/superadmin/boss/form.php');
            }
            $planStmt=$this->db->prepare("SELECT * FROM subscription_plans WHERE id=? AND is_active=1");
            $planStmt->execute([$initialPlanId]);
            $initialPlan=$planStmt->fetch();
            if (!$initialPlan) {
                $this->flash('error','Le plan sélectionné n’est plus actif.');
                redirect('/superadmin/boss/form.php');
            }
            $starts=$this->subscriptionStartTimestamp($starts);
            $ends=$this->subscriptionEndDate(new DateTimeImmutable($starts),$period,(int)$initialPlan['trial_days']);
            $this->db->beginTransaction();
            try {
                $stmt=$this->db->prepare("INSERT INTO users (name,email,phone,password,role,is_active) VALUES (?,?,?,?,'boss',?)");
                $stmt->execute([$name,$login,$phone!==''?$phone:null,password_hash($password,PASSWORD_DEFAULT),$active]);
                $newBossId=(int)$this->db->lastInsertId();
                (new BossAccount($this->db))->ensure($newBossId);
                $stmt=$this->db->prepare("INSERT INTO subscriptions (boss_id,plan_id,period,starts_at,ends_at,status)
                    VALUES (?,?,?,?,?,?)");
                $stmt->execute([$newBossId,$initialPlanId,$period,$starts,$ends,$ends>date('Y-m-d H:i:s')?'active':'expired']);
                $this->db->commit();
            } catch (Throwable $e) {
                if ($this->db->inTransaction()) $this->db->rollBack();
                throw $e;
            }
            $this->logAction('boss.created','Compte Boss #'.$newBossId.' créé.');
            $price=(int)$initialPlan['price_'.$period];
            $this->flash('success','Compte Boss créé avec le plan '.$initialPlan['name'].' (tarif catalogue : '.formatMoney($price).'). Le paiement reste géré hors plateforme.');
            redirect('/superadmin/boss/detail.php?id='.$newBossId);
        }
        $defaultPlanId=0;
        foreach($plans as $plan) if ($plan['code']==='frere') $defaultPlanId=(int)$plan['id'];
        if ($defaultPlanId===0&&!empty($plans)) $defaultPlanId=(int)$plans[0]['id'];
        $this->render('boss-form',compact('boss','plans','defaultPlanId'));
    }

    public function offers(): void
    {
        $offerModel=new Offer($this->db);
        if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
            $this->csrf();
            $action=(string)($_POST['action']??'');
            if ($action==='create' || $action==='update') {
                $id=filter_var($_POST['offer_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                $name=trim((string)($_POST['name']??''));
                $description=trim((string)($_POST['description']??''));
                $operator=trim((string)($_POST['operator']??''));
                $type=(string)($_POST['type']??'');
                $operatorPrice=filter_var($_POST['operator_price']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
                $sortOrder=filter_var($_POST['sort_order']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
                if (($action==='update' && !$id) || $name==='' || strlen($name)>150 || strlen($description)>255
                    || $operator==='' || strlen($operator)>50 || !in_array($type,['data','voix','unites','mixte'],true)
                    || $operatorPrice===false || $sortOrder===false) {
                    $this->flash('error','Vérifiez le nom, l’opérateur, le type, le prix opérateur et l’ordre.');
                    redirect('/superadmin/offres.php');
                }
                $ok=$action==='create'
                    ? $offerModel->createGlobal($name,$description,$operator,$type,$operatorPrice,$sortOrder)
                    : $offerModel->updateGlobal($id,$name,$description,$operator,$type,$operatorPrice,$sortOrder);
                $this->flash($ok?'success':'error',$ok?($action==='create'?'Offre ajoutée au catalogue global.':'Offre globale modifiée.'):'L’offre globale n’a pas pu être enregistrée.');
                if ($ok) $this->logAction('offer.'.($action==='create'?'created':'updated'),$action==='create'?'Offre globale « '.$name.' » créée.':'Offre globale #'.$id.' modifiée.');
            } elseif ($action==='toggle') {
                $id=filter_var($_POST['offer_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                $offer=$id?$offerModel->findGlobal($id):null;
                $ok=$offer ? $offerModel->setGlobalActive($id,!(bool)$offer['is_active']) : false;
                $this->flash($ok?'success':'error',$ok?'Statut global de l’offre mis à jour.':'Offre introuvable ou statut non modifié.');
                if ($ok) $this->logAction('offer.status.updated','Statut de l’offre globale #'.$id.' modifié.');
            } else {
                $this->flash('error','Action inconnue.');
            }
            redirect('/superadmin/offres.php');
        }

        $offers=$offerModel->allGlobal();
        $search=is_string($_GET['q']??null)?trim($_GET['q']):'';
        $operatorFilter=is_string($_GET['operator']??null)?trim($_GET['operator']):'';
        $statusFilter=is_string($_GET['status']??null)&&in_array($_GET['status'],['all','active','inactive'],true)?$_GET['status']:'all';
        $typeFilter=is_string($_GET['type']??null)&&in_array($_GET['type'],['all','data','voix','unites','mixte'],true)?$_GET['type']:'all';
        $operators=array_values(array_unique(array_column($offers,'operator')));
        $filtered=array_values(array_filter($offers,static function(array $offer) use ($search,$operatorFilter,$statusFilter,$typeFilter):bool {
            return ($search===''||stripos($offer['name'],$search)!==false||stripos($offer['operator'],$search)!==false||stripos((string)$offer['description'],$search)!==false)
                && ($operatorFilter===''||$offer['operator']===$operatorFilter)
                && ($statusFilter==='all'||($statusFilter==='active'&&(bool)$offer['is_active'])||($statusFilter==='inactive'&&!(bool)$offer['is_active']))
                && ($typeFilter==='all'||$offer['type']===$typeFilter);
        }));
        $stats=['total'=>count($offers),'active'=>count(array_filter($offers,static fn(array $offer):bool=>(bool)$offer['is_active']))];
        $stats['enabled_pairs']=(int)$this->db->query("SELECT COUNT(*) FROM boss_offers WHERE is_active=1")->fetchColumn();
        $this->render('offers',compact('offers','filtered','operators','search','operatorFilter','statusFilter','typeFilter','stats'));
    }

    public function transactions(): void
    {
        $status=is_string($_GET['status']??null)?$_GET['status']:'';
        $bossId=filter_var($_GET['boss_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $sql="SELECT t.reference,t.amount,t.cost,t.status,t.client_phone,t.created_at,
                b.name AS boss_name,p.name AS partner_name,o.name AS offer_name,o.operator
            FROM transactions t JOIN users b ON b.id=t.boss_id LEFT JOIN users p ON p.id=t.partner_id
            LEFT JOIN offers o ON o.id=t.offer_id WHERE 1=1";
        $params=[];
        if (in_array($status,['pending','success','failed','cancelled'],true)) {
            $sql.=" AND t.status=?";
            $params[]=$status;
        } else {
            $status='';
        }
        if ($bossId) {
            $sql.=" AND t.boss_id=?";
            $params[]=$bossId;
        }
        if (is_string($_GET['from']??null)&&preg_match('/^\d{4}-\d{2}-\d{2}$/',$_GET['from'])) {
            $sql.=" AND t.created_at>=?";
            $params[]=$_GET['from'].' 00:00:00';
        }
        if (is_string($_GET['to']??null)&&preg_match('/^\d{4}-\d{2}-\d{2}$/',$_GET['to'])) {
            $sql.=" AND t.created_at<?";
            $params[]=(new DateTimeImmutable($_GET['to']))->modify('+1 day')->format('Y-m-d 00:00:00');
        }
        $sql.=" ORDER BY t.created_at DESC LIMIT 500";
        $stmt=$this->db->prepare($sql);
        $stmt->execute($params);
        $transactions=$stmt->fetchAll();
        $bosses=$this->db->query("SELECT id,name FROM users WHERE role='boss' ORDER BY name")->fetchAll();
        $this->render('transactions',compact('transactions','bosses','status','bossId'));
    }

    public function plans(): void
    {
        if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
            $this->csrf();
            if (($_POST['action']??'')==='toggle') {
                $toggleId=filter_var($_POST['plan_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                $stmt=$this->db->prepare("UPDATE subscription_plans SET is_active=1-is_active WHERE id=?");
                $stmt->execute([$toggleId?:0]);
                $this->flash($stmt->rowCount()?'success':'error',$stmt->rowCount()?'Statut du plan mis à jour.':'Plan introuvable ou inchangé.');
                if ($stmt->rowCount()) $this->logAction('plan.status.updated','Statut du plan #'.$toggleId.' modifié.');
                redirect('/superadmin/plans.php');
            }
            $id=filter_var($_POST['plan_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $code=strtolower(trim((string)($_POST['code']??'')));
            $name=trim((string)($_POST['name']??''));
            $maxPartners=filter_var($_POST['max_partners']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
            $maxTransactions=filter_var($_POST['max_transactions_month']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
            $priceTrial=filter_var($_POST['price_trial']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
            $trialDays=filter_var($_POST['trial_days']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>365]]);
            $prices=[];
            foreach (['weekly','monthly','quarterly','yearly'] as $period) {
                $prices[$period]=filter_var($_POST['price_'.$period]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
            }
            $features=[
                'account_float'=>($_POST['account_float']??'')==='1',
                'ceilings'=>(string)($_POST['ceilings']??''),
                'promo_qr'=>($_POST['promo_qr']??'')==='1',
                'cash_management'=>(string)($_POST['cash_management']??''),
                'offer_catalog'=>($_POST['offer_catalog']??'')==='1',
                'client_platform'=>($_POST['client_platform']??'')==='1',
                'commissions'=>(string)($_POST['commissions']??''),
                'statistics'=>(string)($_POST['statistics']??''),
                'export_csv'=>($_POST['export_csv']??'')==='1',
                'history_days'=>filter_var($_POST['history_days']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>36500]]),
                'support'=>(string)($_POST['support']??''),
                'max_boss_users'=>filter_var($_POST['max_boss_users']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]),
                'white_label'=>($_POST['white_label']??'')==='1',
                'api_access'=>($_POST['api_access']??'')==='1',
            ];
            $validFeatures=in_array($features['ceilings'],['basic','standard','advanced','none'],true)
                &&in_array($features['cash_management'],['basic','standard','advanced','none'],true)
                &&in_array($features['commissions'],['basic','standard','advanced','none'],true)
                &&in_array($features['statistics'],['basic','advanced','none'],true)
                &&in_array($features['support'],['standard','priority','dedicated'],true)
                &&$features['history_days']!==false&&$features['max_boss_users']!==false;
            $existingCode=null;
            if ($id) {
                $stmt=$this->db->prepare("SELECT code FROM subscription_plans WHERE id=?");
                $stmt->execute([$id]);
                $existingCode=$stmt->fetchColumn();
                if ($existingCode!==false&&$existingCode!==null) $code=(string)$existingCode;
            }
            if ($name===''||strlen($name)>100||!preg_match('/^[a-z0-9_-]{2,50}$/',$code)
                ||$maxPartners===false||$maxTransactions===false||$priceTrial===false||$trialDays===false
                ||in_array(false,$prices,true)||!$validFeatures||($id&&$existingCode===false)) {
                $this->flash('error','Vérifiez le nom, les limites, les prix et les options du plan.');
                redirect('/superadmin/plans.php');
            }
            $featureJson=json_encode($features,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            try {
                if ($id) {
                    $stmt=$this->db->prepare("UPDATE subscription_plans SET name=?,max_partners=?,max_transactions_month=?,
                            price_trial=?,trial_days=?,price_weekly=?,price_monthly=?,price_quarterly=?,price_yearly=?,
                            has_client_platform=?,features=? WHERE id=?");
                    $stmt->execute([$name,$maxPartners,$maxTransactions,$priceTrial,$trialDays,$prices['weekly'],$prices['monthly'],
                        $prices['quarterly'],$prices['yearly'],(int)$features['client_platform'],$featureJson,$id]);
                } else {
                    $stmt=$this->db->prepare("INSERT INTO subscription_plans
                            (code,name,max_partners,max_transactions_month,price_trial,trial_days,price_weekly,price_monthly,
                                price_quarterly,price_yearly,has_client_platform,features,is_active)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?, ?,1)");
                    $stmt->execute([$code,$name,$maxPartners,$maxTransactions,$priceTrial,$trialDays,$prices['weekly'],
                        $prices['monthly'],$prices['quarterly'],$prices['yearly'],(int)$features['client_platform'],$featureJson]);
                }
            } catch (PDOException $e) {
                if ($e->getCode()==='23000') {
                    $this->flash('error','Ce code de plan existe déjà.');
                    redirect('/superadmin/plans.php');
                }
                throw $e;
            }
            $this->flash('success','Plan enregistré.');
            $this->logAction($id?'plan.updated':'plan.created','Plan SaaS '.$code.' enregistré.');
            redirect('/superadmin/plans.php');
        }
        $plans=$this->db->query("SELECT p.*,(SELECT COUNT(*) FROM subscriptions s WHERE s.plan_id=p.id AND s.status='active') AS active_subscriptions FROM subscription_plans p ORDER BY p.price_monthly,p.name")->fetchAll();
        $featureDefaults=[
            'account_float'=>false,'ceilings'=>'none','promo_qr'=>false,'cash_management'=>'none',
            'offer_catalog'=>false,'client_platform'=>false,'commissions'=>'none','statistics'=>'none',
            'export_csv'=>false,'history_days'=>0,'support'=>'standard','max_boss_users'=>1,
            'white_label'=>false,'api_access'=>false,
        ];
        foreach($plans as &$plan) {
            $decoded=json_decode((string)($plan['features']??''),true);
            $plan['feature_values']=array_merge($featureDefaults,is_array($decoded)?$decoded:[]);
        }
        unset($plan);
        $this->render('plans',compact('plans'));
    }

    public function statistics(): void
    {
        $stats=[
            'transactions'=>(int)$this->db->query("SELECT COUNT(*) FROM transactions")->fetchColumn(),
            'success'=>(int)$this->db->query("SELECT COUNT(*) FROM transactions WHERE status='success'")->fetchColumn(),
            'volume'=>(int)$this->db->query("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE status='success'")->fetchColumn(),
            'bosses'=>(int)$this->db->query("SELECT COUNT(*) FROM users WHERE role='boss'")->fetchColumn(),
        ];
        $stats['success_rate']=$stats['transactions']>0?round($stats['success']*100/$stats['transactions'],1):0;
        $daily=$this->db->query("SELECT DATE(created_at) AS day,COUNT(*) AS transactions,
                SUM(status='success') AS successful,COALESCE(SUM(CASE WHEN status='success' THEN amount ELSE 0 END),0) AS volume
            FROM transactions WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL 29 DAY)
            GROUP BY DATE(created_at) ORDER BY day DESC")->fetchAll();
        $operators=$this->db->query("SELECT COALESCE(o.operator,'Inconnue') AS operator,COUNT(*) AS transactions,
                SUM(t.status='success') AS successful,
                COALESCE(SUM(CASE WHEN t.status='success' THEN t.amount ELSE 0 END),0) AS volume
            FROM transactions t LEFT JOIN offers o ON o.id=t.offer_id
            GROUP BY o.operator ORDER BY volume DESC")->fetchAll();
        $bosses=$this->db->query("SELECT b.id,b.name,COUNT(t.id) AS transactions,
                COALESCE(SUM(CASE WHEN t.status='success' THEN t.amount ELSE 0 END),0) AS volume
            FROM users b LEFT JOIN transactions t ON t.boss_id=b.id
            WHERE b.role='boss' GROUP BY b.id,b.name ORDER BY volume DESC LIMIT 20")->fetchAll();
        $this->render('statistics',compact('stats','daily','operators','bosses'));
    }

    public function settings(): void
    {
        $config=require __DIR__.'/../config/app.php';
        $databaseStatus='Connectée';
        $databaseTables=(int)$this->db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()")->fetchColumn();
        $this->render('settings',compact('config','databaseStatus','databaseTables'));
    }

    public function logs(): void
    {
        $logs=$this->db->query("SELECT l.*,u.name AS user_name,u.role AS user_role FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id ORDER BY l.created_at DESC LIMIT 200")->fetchAll();
        $this->render('logs',compact('logs'));
    }

    private function parseDate(string $value): ?string
    {
        $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
        $errors=DateTimeImmutable::getLastErrors();
        if (!$date||($errors!==false&&($errors['warning_count']>0||$errors['error_count']>0))||$date->format('Y-m-d')!==$value) return null;
        return $date->format('Y-m-d 00:00:00');
    }

    private function subscriptionEndDate(DateTimeImmutable $start,string $period,int $trialDays): string
    {
        if ($period==='trial') return $start->modify('+'.$trialDays.' days')->format('Y-m-d H:i:s');
        if ($period==='weekly') return $start->modify('+7 days')->format('Y-m-d H:i:s');
        $months=['monthly'=>1,'quarterly'=>3,'yearly'=>12][$period]??0;
        $day=(int)$start->format('d');
        $target=$start->modify('first day of this month')->modify('+'.$months.' months');
        $targetDay=min($day,(int)$target->format('t'));
        return $target->setDate((int)$target->format('Y'),(int)$target->format('m'),$targetDay)
            ->setTime((int)$start->format('H'),(int)$start->format('i'),(int)$start->format('s'))
            ->format('Y-m-d H:i:s');
    }

    private function subscriptionStartTimestamp(string $start): string
    {
        return substr($start,0,10)===date('Y-m-d')?date('Y-m-d H:i:s'):$start;
    }
}
