<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $table = 'invoices';

    protected $fillable = [
        'number', 'vendor_invoice_no', 'vendor_id', 'po_id', 'contract_id', 'receipt_id', 'title',
        'invoice_date', 'due_date', 'subtotal', 'tax_rate', 'tax_amount', 'withholding',
        'total_amount', 'paid_amount', 'status', 'match_po', 'match_receipt', 'match_price',
        'match_variance', 'match_notes', 'submitted_by', 'verified_by', 'approved_by',
        'payment_proof_path', 'paid_at', 'payment_method', 'notes', 'rejection_reason',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'withholding' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'match_po' => 'boolean',
        'match_receipt' => 'boolean',
        'match_price' => 'boolean',
        'match_variance' => 'decimal:2',
        'paid_at' => 'date',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function po(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class, 'receipt_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class, 'invoice_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->due_date !== null
            && $this->due_date->isPast()
            && ! in_array($this->status, ['paid', 'cancelled', 'partially_paid'], true);
    }

    /**
     * Three-way matching: cocokkan PO vs penerimaan vs invoice.
     * @return array{match_po: bool, match_receipt: bool, match_price: bool, variance: float, notes: string}
     */
    public function performThreeWayMatch(): array
    {
        $notes = [];

        // 1) Kecocokan PO
        $poOk = $this->po_id !== null && $this->po !== null
            && in_array($this->po->status, ['approved', 'sent', 'acknowledged', 'partially_received', 'received', 'completed'], true);
        $notes[] = $poOk ? 'PO valid dan aktif.' : 'PO tidak ditemukan atau belum disetujui.';

        // 2) Kecocokan penerimaan
        $receiptOk = $this->receipt_id !== null && $this->receipt !== null
            && in_array($this->receipt->status, ['verified', 'completed'], true);
        $notes[] = $receiptOk ? 'Penerimaan (BAST) terverifikasi.' : 'Penerimaan belum terverifikasi.';

        // 3) Kecocokan harga/nilai
        $variance = 0.0;
        $priceOk = true;

        if ($this->po) {
            $poTotal = (float) $this->po->grand_total;
            $invTotal = (float) $this->total_amount;
            $variance = round($invTotal - $poTotal, 2);
            $priceOk = abs($variance) < 0.01;
            $notes[] = $priceOk
                ? 'Nilai invoice sama dengan PO.'
                : sprintf('Selisih nilai invoice vs PO: %s.', number_format($variance, 2));
        } else {
            $priceOk = false;
        }

        $result = [
            'match_po' => $poOk,
            'match_receipt' => $receiptOk,
            'match_price' => $priceOk,
            'variance' => $variance,
            'notes' => implode(' ', $notes),
        ];

        $this->update([
            'match_po' => $result['match_po'],
            'match_receipt' => $result['match_receipt'],
            'match_price' => $result['match_price'],
            'match_variance' => $result['variance'],
            'match_notes' => $result['notes'],
            'status' => ($poOk && $receiptOk && $priceOk) ? 'matched' : 'document_check',
        ]);

        return $result;
    }
}
