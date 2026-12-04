<?php
require_once __DIR__ . '/../models/Ceiling.php';

class CeilingService
{
    private Ceiling $ceiling;
    public function __construct(?PDO $db=null) { $this->ceiling=new Ceiling($db); }
    public function resetExpiredCounters(): int { return $this->ceiling->resetExpiredCounters(); }
    public function usagePercent(int $used, int $limit): int
    {
        return $limit > 0 ? min(100,(int)round($used*100/$limit)) : 0;
    }
}
