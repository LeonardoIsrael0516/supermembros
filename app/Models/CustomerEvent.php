<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerEvent extends Model
{
    public const TYPE_CADASTROU = 'cadastrou';
    public const TYPE_COMPROU = 'comprou';
    public const TYPE_PAGAMENTO_PENDENTE = 'pagamento_pendente';
    public const TYPE_PAGAMENTO_FALHOU = 'pagamento_falhou';
    public const TYPE_ACESSOU_AREA_MEMBROS = 'acessou_area_membros';
    public const TYPE_INICIOU_AULA = 'iniciou_aula';
    public const TYPE_CONCLUIU_AULA = 'concluiu_aula';
    public const TYPE_CONCLUIU_MODULO = 'concluiu_modulo';
    public const TYPE_CONCLUIU_CURSO = 'concluiu_curso';
    public const TYPE_EMITIU_CERTIFICADO = 'emitiu_certificado';
    public const TYPE_COMENTOU = 'comentou';
    public const TYPE_DESBLOQUEOU_CONQUISTA = 'desbloqueou_conquista';
    public const TYPE_ASSINATURA_RENOVOU = 'assinatura_renovou';
    public const TYPE_ASSINATURA_CANCELOU = 'assinatura_cancelou';

    public const TYPES = [
        self::TYPE_CADASTROU,
        self::TYPE_COMPROU,
        self::TYPE_PAGAMENTO_PENDENTE,
        self::TYPE_PAGAMENTO_FALHOU,
        self::TYPE_ACESSOU_AREA_MEMBROS,
        self::TYPE_INICIOU_AULA,
        self::TYPE_CONCLUIU_AULA,
        self::TYPE_CONCLUIU_MODULO,
        self::TYPE_CONCLUIU_CURSO,
        self::TYPE_EMITIU_CERTIFICADO,
        self::TYPE_COMENTOU,
        self::TYPE_DESBLOQUEOU_CONQUISTA,
        self::TYPE_ASSINATURA_RENOVOU,
        self::TYPE_ASSINATURA_CANCELOU,
    ];

    public const LABELS = [
        self::TYPE_CADASTROU => 'Cadastrou',
        self::TYPE_COMPROU => 'Comprou',
        self::TYPE_PAGAMENTO_PENDENTE => 'Pagamento pendente',
        self::TYPE_PAGAMENTO_FALHOU => 'Pagamento falhou',
        self::TYPE_ACESSOU_AREA_MEMBROS => 'Acessou área de membros',
        self::TYPE_INICIOU_AULA => 'Iniciou aula',
        self::TYPE_CONCLUIU_AULA => 'Concluiu aula',
        self::TYPE_CONCLUIU_MODULO => 'Concluiu módulo',
        self::TYPE_CONCLUIU_CURSO => 'Concluiu curso',
        self::TYPE_EMITIU_CERTIFICADO => 'Emitiu certificado',
        self::TYPE_COMENTOU => 'Comentou',
        self::TYPE_DESBLOQUEOU_CONQUISTA => 'Desbloqueou conquista',
        self::TYPE_ASSINATURA_RENOVOU => 'Assinatura renovou',
        self::TYPE_ASSINATURA_CANCELOU => 'Assinatura cancelou',
    ];

    protected $fillable = ['tenant_id', 'user_id', 'type', 'product_id', 'payload'];

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
