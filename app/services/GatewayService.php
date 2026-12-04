<?php
class GatewayService
{
    private string $baseUrl;
    private string $token;
    public function __construct(?string $baseUrl=null, ?string $token=null)
    {
        $this->baseUrl=rtrim($baseUrl ?: (string)getenv('GATEWAY_URL'),' /');
        $this->token=$token ?: (string)getenv('GATEWAY_TOKEN');
    }
    public function isConfigured(): bool { return $this->baseUrl !== '' && $this->token !== ''; }
    public function post(string $path,array $payload): array
    {
        if (!$this->isConfigured()) return ['success'=>false,'error'=>'Passerelle non configurée'];
        if (!function_exists('curl_init')) return ['success'=>false,'error'=>'Extension cURL indisponible'];
        $ch=curl_init($this->baseUrl.'/'.$path);
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload),CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$this->token],CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>30]);
        $body=curl_exec($ch); $status=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
        if ($body===false || $status>=400) return ['success'=>false,'error'=>'Erreur passerelle'];
        $decoded=json_decode($body,true);
        return is_array($decoded)?$decoded:['success'=>false,'error'=>'Réponse invalide'];
    }
}
