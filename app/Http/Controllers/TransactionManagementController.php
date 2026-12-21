<?php

namespace App\Http\Controllers;

use App\Helpers\Response;
use App\Http\Resources\DetailTransactionResource;
// use App\Http\Resources\SimpleTransactionResource;
use App\Models\Document;
use App\Models\Member;
use App\Models\Site;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\TubeBarcode;
use App\Models\TubeTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TransactionManagementController extends Controller
{
    public function index(Request $r)
    {
        $user = $r->user();
        $sites = $user->userSites->pluck('site_id');
        $r->validate([
            'search' => 'bail|nullable|string|max:50',
            'date_start' => 'bail|nullable|date_format:Y-m-d',
            'date_end' => 'bail|nullable|date_format:Y-m-d',
            'site' => 'bail|nullable|string',
            'member' => 'bail|nullable|string',
            'in_or_out' => 'bail|nullable|string',
            'condition' => 'bail|nullable|string',
            'paginate' => 'bail|nullable|integer|min:1'
        ]);

        try {
            $_transactions = Transaction::when($r->filled('search'), function ($query) use ($r) {
                $query->where(function ($q) use ($r) {
                    $q->whereHas('site', function ($q2) use ($r) {
                        $q2->where('name', 'like', '%' . $r->input('search') . '%');
                    })
                    ->orWhereHas('member', function ($q3) use ($r) {
                        $q3->where('name', 'like', '%' . $r->input('search') . '%');
                    })
                    ->orWhereHas('member', function ($q3) use ($r) {
                        $q3->where('code', 'like', '%' . $r->input('search') . '%');
                    });
                });
            })
            ->when($user->level != 0, function ($q) use ($sites) {
                $q->whereIn('site_id', $sites);
            })
            ->when($r->filled('date_start') && $r->filled('date_end'), function ($q) use ($r) {
                $q->whereDate('date', '>=', $r->input('date_start'))
                  ->whereDate('date', '<=', $r->input('date_end'));
            })
            ->when($r->filled('date_start') && !$r->filled('date_end'), function ($q) use ($r) {
                $q->whereDate('date', $r->input('date_start'));
            })
            ->when($r->filled('date_end') && !$r->filled('date_start'), function ($q) use ($r) {
                $q->whereDate('date', $r->input('date_end'));
            })
            ->when($r->input('site'), function ($q, $site) {
                $q->whereRelation('site', 'uid', $site);
            })
            ->when($r->input('member'), function ($q, $member) {
                $q->whereRelation('member', 'uid', $member);
            })
            ->when($r->input('in_or_out'), function ($q, $inorout) {
                $q->where('transaction_type', $inorout);
            })
            ->when($r->input('condition'), function ($q, $condition) {
                $q->where('tube_status', $condition);
            })
            ->orderByDesc('date')
            ->orderByDesc('created_at');
            if ($r->filled('paginate')) {
                $transactions = $_transactions->paginate($r->integer('paginate'));
            } else {
                $transactions = $_transactions->get();
            }
            return DetailTransactionResource::collection($transactions);
        } catch (\Throwable $th) {
            return Response::internalError($th->getMessage());
        }
    }

    public function detail(Request $r, string $uid)
    {
        $user = $r->user();
        $sites = $user->userSites->pluck('site_id');
        $transaction = Transaction::where('uid', $uid)
        ->when($user->level != 0, function ($q) use ($sites) {
            $q->whereIn('site_id', $sites);
        })
        ->firstOrFail();
        return new DetailTransactionResource($transaction);
    }

    public function create(Request $r)
    {
        $user = $r->user();
        $sites = $user->userSites->pluck('site_id');
        $r->validate([
            'site' => 'bail|required|exists:sites,uid',
            'member' => 'bail|nullable|exists:members,uid',
            'date' => 'bail|required|date_format:Y-m-d H:i',
            'transaction_type' => 'bail|required|in:in,out,return,sell',
            'tube_status' => 'bail|required|in:filled,empty,broken,expired,display',
            'note' => 'bail|nullable|string|max:500',
            'document' => 'bail|nullable|file|max:10240|mimes:pdf',
            'nominal' => 'bail|nullable|numeric|min:0',
            'barcodes' => 'bail|required|array|min:1',
            'barcodes.*' => 'bail|required|string',
        ], [
            'site.required' => 'Tentukan cabang',
            'date.required' => 'Masukkan tanggal transaksi',
            'date.date_format' => 'Format tanggal tidak valid',
            'transaction_type.required' => 'Tentukan jenis transaksi',
            'tube_status.required' => 'Tentukan status tabung',
            'note.max' => 'Catatan maksimal 500 karakter',
            'document.max' => 'Ukuran file maksimal 10MB',
            'document.mimes' => 'Format file harus PDF, JPG, JPEG, atau PNG',
            'nominal.min' => 'Nominal tidak valid',
            'barcodes.required' => 'Masukkan barcode tabung',
            'barcodes.min' => 'Input tidak sesuai',
            'barcodes.*.required' => 'Masukkan barcode tabung'
        ]);

        if ($r->input('transaction_type') == 'sell' && $r->isNotFilled('member')) {
            return Response::validation(['member' => ['Tentukan member']]);
        }
        $site = Site::where('uid', $r->input('site'))
        ->when($user->level != 0, function ($q) use ($sites) {
            $q->whereIn('id', $sites);
        })->first();
        if(!$site) {
            return Response::validation(['site' => __('validation.in')]);
        }

        DB::beginTransaction();
        try {
            $transaction = new Transaction;
            $transaction->site()->associate($site);
            if ($r->filled('member')) {
                $member = Member::where('uid', $r->input('member'))->firstOrFail();
                $transaction->member()->associate($member);
            }
            $transaction->date = $r->input('date');
            $transaction->transaction_type = $r->input('transaction_type');
            $transaction->tube_status = $r->input('tube_status');
            $transaction->note = $r->input('note');
            $transaction->nominal = $r->input('nominal');
            $transaction->save();

            if ($r->hasFile('document')) {
                $file = $r->file('document');
                $path = Storage::disk('documents')->put('transactions', $file);
                $document = new Document;
                $document->documentable()->associate($transaction);
                $document->type = 'transaction';
                $document->path = $path;
                $document->save();
            }

            $errorBarcodes = [];
            foreach ($r->input('barcodes') as $barcode) {
                $tubeBarcode = TubeBarcode::where('barcode', $barcode)->first();
                // check barcode exists
                if (!$tubeBarcode) {
                    $errorBarcodes[] = [
                        'barcode' => $barcode,
                        'message' => 'Tabung tidak ditemukan'
                    ];
                    continue;
                }
                $tube = $tubeBarcode->tube;
                // check active tube
                if (!$tube->active) {
                    $errorBarcodes[] = [
                        'barcode' => $barcode,
                        'message' => 'Tabung tidak aktif'
                    ];
                    continue;
                }
                // check if barcode has change
                if ($tube->barcode != $tubeBarcode->barcode) {
                    $errorBarcodes[] = [
                        'barcode' => $barcode,
                        'message' => 'Kode barcode telah berubah'
                    ];
                    continue;
                }
                // check if tube is in the same site as transaction for out and sell transaction type
                // if (($transaction->transaction_type == 'out' || $transaction->transaction_type == 'sell') && $tube->site?->id !== $transaction->site_id) {
                //     $errorBarcodes[] = [
                //         'barcode' => $barcode,
                //         'message' => 'Tabung tidak ditemukan'
                //     ];
                //     continue;
                // }
                // check tube already sold
                if ($transaction->transaction_type == 'sell' && !$tube->own) {
                    $errorBarcodes[] = [
                        'barcode' => $barcode,
                        'message' => 'Tabung NON DM tidak dapat dijual'
                    ];
                    continue;
                }
                // check if tube is sold but trying to distribute to another member
                // if ($r->filled('member')) {
                //     if ($transaction->transaction_type == 'out' && $tube->second_owner != null && $tube->second_owner != $member) {
                //         $errorBarcodes[] = [
                //             'barcode' => $barcode,
                //             'message' => "Tabung sudah terjual kepada {$tube->second_owner->code}-{$tube->second_owner->name}"
                //         ];
                //         continue;
                //     }
                // }
                // check if tube is not broken/expired
                // if (($transaction->transaction_type == 'out' || $transaction->transaction_type == 'sell') && !$tube->is_usable) {
                //     $errorBarcodes[] = [
                //         'barcode' => $barcode,
                //         'message' => 'Tabung rusak/afkir tidak dapat diproses'
                //     ];
                //     continue;
                // }
                // check if tube already out of site
                // if (($transaction->transaction_type == 'out' || $transaction->transaction_type == 'sell') && $tube->position != 'site') {
                //     $errorBarcodes[] = [
                //         'barcode' => $barcode,
                //         'message' => 'Tabung tidak dapat diproses. CODE: OUT-SITE'
                //     ];
                //     continue;
                // }
                // check if tube already in site
                // if (($transaction->transaction_type == 'in' || $transaction->transaction_type == 'return') && $tube->position == 'site') {
                //     $errorBarcodes[] = [
                //         'barcode' => $barcode,
                //         'message' => 'Tabung tidak dapat diproses. CODE: IN-SITE'
                //     ];
                //     continue;
                // }

                $tubeTransaction = new TubeTransaction;
                $tubeTransaction->tube()->associate($tube);
                $tubeTransaction->site()->associate($site);
                if ($r->filled('member')) {
                    $member = Member::where('uid', $r->input('member'))->firstOrFail();
                    $tubeTransaction->locationable()->associate($member);
                }
                $tubeTransaction->date = $r->input('date');
                $tubeTransaction->transaction_type = $r->input('transaction_type');
                $tubeTransaction->tube_status = $r->input('tube_status');
                $tubeTransaction->save();

                $transactionItem = new TransactionItem;
                $transactionItem->transaction()->associate($transaction);
                $transactionItem->tube()->associate($tube);
                $transactionItem->tubeTransaction()->associate($tubeTransaction);
                $transactionItem->save();
            }
            if (!empty($errorBarcodes)) {
                $errorCount = count($errorBarcodes);
                return Response::errorData($errorBarcodes, "{$errorCount} tabung tidak dapat diproses", 422);
            }
            DB::commit();
            return Response::created();
        } catch (\Throwable $th) {
            DB::rollBack();
            return Response::internalError($th->getMessage());
        }
    }

    public function update(Request $r, string $uid)
    {
        $user = $r->user();
        $sites = $user->userSites->pluck('site_id');
        $transaction = Transaction::where('uid', $uid)
        ->when($user->level != 0, function ($q) use ($sites) {
            $q->whereIn('site_id', $sites);
        })
        ->firstOrFail();
        $r->validate([
            'site' => 'bail|required|exists:sites,uid',
            'member' => 'bail|nullable|exists:members,uid',
            'date' => 'bail|required|date_format:Y-m-d H:i',
            'transaction_type' => 'bail|required|in:in,out,return,sell',
            'tube_status' => 'bail|required|in:filled,empty,broken,expired,display',
            'note' => 'bail|nullable|string|max:500',
        ], [
            'site.required' => 'Tentukan cabang',
            'date.required' => 'Masukkan tanggal transaksi',
            'date.date_format' => 'Format tanggal tidak valid',
            'transaction_type.required' => 'Tentukan jenis transaksi',
            'tube_status.required' => 'Tentukan status tabung',
            'note.max' => 'Catatan maksimal 500 karakter',
        ]);

        if ($r->input('transaction_type') == 'sell' && $r->isNotFilled('member')) {
            return Response::validation(['member' => ['Tentukan member']]);
        }
        $site = Site::where('uid', $r->input('site'))
        ->when($user->level != 0, function ($q) use ($sites) {
            $q->whereIn('id', $sites);
        })->first();
        if(!$site) {
            return Response::validation(['site' => __('validation.in')]);
        }
        try {
            $transaction->site()->associate($site);
            if ($r->filled('member')) {
                $member = Member::where('uid', $r->input('member'))->firstOrFail();
                $transaction->member()->associate($member);
            } else {
                $transaction->member()->dissociate();
            }
            $transaction->date = $r->input('date');
            $transaction->transaction_type = $r->input('transaction_type');
            $transaction->tube_status = $r->input('tube_status');
            $transaction->note = $r->input('note');
            $transaction->nominal = $r->input('nominal');
            $transaction->save();
            foreach ($transaction->transactionItems as $transactionItem) {
                $tubeTransaction = $transactionItem->tubeTransaction;
                $tubeTransaction->date = $r->input('date');
                $tubeTransaction->site()->associate($site);
                if ($r->filled('member')) {
                    $member = Member::where('uid', $r->input('member'))->firstOrFail();
                    $tubeTransaction->locationable()->associate($member);
                } else {
                    $tubeTransaction->locationable()->dissociate();
                }
                $tubeTransaction->transaction_type = $r->input('transaction_type');
                $tubeTransaction->tube_status = $r->input('tube_status');
                $tubeTransaction->save();
            }
            DB::commit();
            return Response::updated();
        } catch (\Throwable $th) {
            DB::rollBack();
            return Response::internalError($th->getMessage());
        }
    }

    public function addItem(Request $r, string $uid)
    {
        $r->validate([
            'barcodes' => 'bail|required|array|min:1',
            'barcodes.*' => 'bail|required|string',
        ], [
            'barcodes.required' => 'Input tidak sesuai',
            'barcodes.min' => 'Masukkan barcode tabung',
        ]);

        $transaction = Transaction::where('uid', $uid)->firstOrFail();
        DB::beginTransaction();
        try {
            $site = $transaction->site;
            $errorBarcodes = [];
            foreach ($r->input('barcodes') as $barcode) {
                $tubeBarcode = TubeBarcode::where('barcode', $barcode)->first();
                // check barcode exists
                if (!$tubeBarcode) {
                    $errorBarcodes[] = [
                        'barcode' => $barcode,
                        'message' => 'Tabung tidak ditemukan'
                    ];
                    continue;
                }
                $tube = $tubeBarcode->tube;
                // check active tube
                if (!$tube->active) {
                    $errorBarcodes[] = [
                        'barcode' => $barcode,
                        'message' => 'Tabung tidak aktif'
                    ];
                    continue;
                }
                // check if barcode has change
                if ($tube->barcode != $tubeBarcode->barcode) {
                    $errorBarcodes[] = [
                        'barcode' => $barcode,
                        'message' => 'Kode barcode telah berubah'
                    ];
                    continue;
                }
                // check if tube is in the same site as transaction for out and sell transaction type
                // if (($transaction->transaction_type == 'out' || $transaction->transaction_type == 'sell') && $tube->site?->id !== $transaction->site_id) {
                //     $errorBarcodes[] = [
                //         'barcode' => $barcode,
                //         'message' => 'Tabung tidak ditemukan'
                //     ];
                //     continue;
                // }
                // check tube already sold
                if ($transaction->transaction_type == 'sell' && !$tube->own) {
                    $errorBarcodes[] = [
                        'barcode' => $barcode,
                        'message' => 'Tabung NON DM tidak dapat dijual'
                    ];
                    continue;
                }
                // check if tube is sold but trying to distribute to another member
                // if ($r->filled('member')) {
                //     if ($transaction->transaction_type == 'out' && $tube->second_owner != null && $tube->second_owner != $member) {
                //         $errorBarcodes[] = [
                //             'barcode' => $barcode,
                //             'message' => "Tabung sudah terjual kepada {$tube->second_owner->code}-{$tube->second_owner->name}"
                //         ];
                //         continue;
                //     }
                // }
                // check if tube is not broken/expired
                // if (($transaction->transaction_type == 'out' || $transaction->transaction_type == 'sell') && !$tube->is_usable) {
                //     $errorBarcodes[] = [
                //         'barcode' => $barcode,
                //         'message' => 'Tabung rusak/afkir tidak dapat diproses'
                //     ];
                //     continue;
                // }
                // check if tube already out of site
                // if (($transaction->transaction_type == 'out' || $transaction->transaction_type == 'sell') && $tube->position != 'site') {
                //     $errorBarcodes[] = [
                //         'barcode' => $barcode,
                //         'message' => 'Tabung tidak dapat diproses. CODE: OUT-SITE'
                //     ];
                //     continue;
                // }
                // check if tube already in site
                // if (($transaction->transaction_type == 'in' || $transaction->transaction_type == 'return') && $tube->position == 'site') {
                //     $errorBarcodes[] = [
                //         'barcode' => $barcode,
                //         'message' => 'Tabung tidak dapat diproses. CODE: IN-SITE'
                //     ];
                //     continue;
                // }

                // check if tube already in transaction
                if ($transaction->transactionItems()->whereRelation('tube', 'id', $tube->id)->exists()) {
                    $errorBarcodes[] = [
                        'barcode' => $barcode,
                        'message' => 'Tabung sudah ada'
                    ];
                    continue;
                }

                $tubeTransaction = new TubeTransaction;
                $tubeTransaction->tube()->associate($tube);
                $tubeTransaction->site()->associate($site);
                if ($transaction->member) {
                    $tubeTransaction->locationable()->associate($transaction->member);
                }
                $tubeTransaction->date = $transaction->date;
                $tubeTransaction->transaction_type = $transaction->transaction_type;
                $tubeTransaction->tube_status = $transaction->tube_status;
                $tubeTransaction->save();

                $transactionItem = new TransactionItem;
                $transactionItem->transaction()->associate($transaction);
                $transactionItem->tube()->associate($tube);
                $transactionItem->tubeTransaction()->associate($tubeTransaction);
                $transactionItem->save();
            }
            if (!empty($errorBarcodes)) {
                $errorCount = count($errorBarcodes);
                return Response::errorData($errorBarcodes, "{$errorCount} tabung tidak dapat diproses", 422);
            }
            DB::commit();
            return Response::created();
        } catch (\Throwable $th) {
            DB::rollBack();
            return Response::internalError($th->getMessage());
        }
    }

    public function delete(Request $r, string $uid)
    {
        $user = $r->user();
        $sites = $user->userSites->pluck('site_id');
        $transaction = Transaction::where('uid', $uid)
        ->when($user->level != 0, function ($q) use ($sites) {
            $q->whereIn('site_id', $sites);
        })
        ->firstOrFail();
        try {
            foreach ($transaction->transactionItems as $transactionItem) {
                // if ($transactionItem->tubeTransaction->is_past) {
                //     return Response::error('Transaksi tidak dapat dihapus');
                // }
                $transactionItem->tubeTransaction->delete();
            }
            $transaction->delete();
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            return Response::internalError($th->getMessage());
        }
    }

    public function deleteItem(string $uid, string $tubeUid)
    {
        $transactionItem = TransactionItem::whereRelation('tube', 'uid', $tubeUid)
        ->whereRelation('transaction', 'uid', $uid)
        ->firstOrFail();
        try {
            // if ($transactionItem->tubeTransaction->is_past) {
            //     return Response::error('Item tidak dapat dihapus');
            // }
            $transactionItem->tubeTransaction->delete();
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            return Response::internalError($th->getMessage());
        }
    }

    public function export(Request $r)
    {
        $user = $r->user();
        $sites = $user->userSites->pluck('site_id');
        $r->validate([
            'search' => 'bail|nullable|string|max:50',
            'date_start' => 'bail|nullable|date_format:Y-m-d',
            'date_end' => 'bail|nullable|date_format:Y-m-d',
            'site' => 'bail|nullable|string',
            'member' => 'bail|nullable|string',
            'in_or_out' => 'bail|nullable|string',
            'condition' => 'bail|nullable|string',
        ]);

        try {
            $_transactions = DB::table('transactions as t')
            ->leftJoin('members as m', 'm.id', '=', 't.member_id')
            ->leftJoin('sites as s', 's.id', '=', 't.site_id')
            ->select([
                't.id',
                't.date',
                't.created_at',
                't.transaction_type',
                't.tube_status',
                's.name as site_name',
                'm.code as member_code',
                'm.name as member_name',
            ])
            ->selectSub(function ($query) {
                $query->from('transaction_items as ti')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('ti.transaction_id', 't.id');
            }, 'transaction_items_count')
            ->when($r->filled('search'), function ($query) use ($r) {
                $search = '%' . $r->input('search') . '%';

                $query->where(function ($q) use ($search) {
                    $q->where('s.name', 'like', $search)
                        ->orWhere('m.name', 'like', $search)
                        ->orWhere('m.code', 'like', $search);
                });
            })
            ->when($user->level != 0, function ($q) use ($sites) {
                $q->whereIn('t.site_id', $sites);
            })
            ->when($r->filled('date_start') && $r->filled('date_end'), function ($q) use ($r) {
                $q->whereDate('t.date', '>=', $r->input('date_start'))
                  ->whereDate('t.date', '<=', $r->input('date_end'));
            })
            ->when($r->filled('date_start') && !$r->filled('date_end'), function ($q) use ($r) {
                $q->whereDate('t.date', $r->input('date_start'));
            })
            ->when($r->filled('date_end') && !$r->filled('date_start'), function ($q) use ($r) {
                $q->whereDate('t.date', $r->input('date_end'));
            })
            ->when($r->input('site'), function ($q, $site) {
                $q->where('s.uid', $site);
            })
            ->when($r->input('member'), function ($q, $member) {
                $q->where('m.uid', $member);
            })
            ->when($r->input('in_or_out'), function ($q, $inorout) {
                $q->where('t.transaction_type', $inorout);
            })
            ->when($r->input('condition'), function ($q, $condition) {
                $q->where('t.tube_status', $condition);
            })
            ->orderByDesc('t.date')
            ->orderByDesc('t.created_at')
            ->get();
            return Response::successData($_transactions);
        } catch (\Throwable $th) {
            return Response::internalError($th->getMessage());
        }
    }
}
