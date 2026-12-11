<?php

namespace App\Http\Controllers;

use App\Exports\TubeExcelExport;
use App\Helpers\ImageCompress;
use App\Helpers\Response;
use App\Http\Resources\DetailTubeResource;
use App\Http\Resources\IndexTubeResource;
use App\Http\Resources\TubeNumberResource;
use App\Models\Image;
use App\Models\Tube;
use App\Models\TubeBarcode;
use App\Models\TubeContent;
use App\Models\TubeContentType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel;

class TubeManagementController extends Controller
{
    public function index(Request $r)
    {
        // $user = $r->user();
        // $sites = $user->userSites->pluck('site_id');
        $r->validate([
            'search' => 'bail|nullable|string|max:50',
            'content' => 'bail|nullable|string',
            'type' => 'bail|nullable|string',
            'own' => 'bail|nullable|boolean',
            'active' => 'bail|nullable|boolean',
            'paginate' => 'bail|nullable|integer|min:1'
        ]);

        try {
            $_tubes = Tube::when($r->input('search'), function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->where('number', 'like', '%'.$search.'%')
                    ->orWhereRelation('latestTubeBarcode', 'barcode', 'like', '%'.$search.'%');
                });
            })
            // ->when($user->level != 0, function ($q) use ($sites) {
            //     $q->whereHas('latestTubeTransaction', function ($q) use ($sites) {
            //         $q->whereIn('site_id', $sites)
            //         ->where(function ($q) {
            //             $q->where(function ($q) {
            //                 $q->where('transaction_type', 'out')
            //                 ->whereNotNull('locationable_type');
            //             })
            //             ->orWhereIn('transaction_type', ['in', 'sell', 'return', 'refill', 'fixing']);
            //         });
            //     });
            // })
            ->when($r->input('content'), function ($q, $content) {
                $q->whereRelation('latestTubeContent.tubeContentType', 'uid', $content);
            })
            ->when($r->input('type'), function ($q, $type) {
                $q->where('type', $type);
            })
            ->when($r->filled('own'), function ($q) use ($r) {
                if ($r->boolean('own')) {
                    $q->where('own', true)
                    ->whereDoesntHave('tubeTransactions', function ($q) {
                        $q->where('transaction_type', 'sell');
                    });
                } else {
                    $q->where(function ($q) {
                        $q->where('own', false)
                        ->orWhereHas('tubeTransactions', function ($q) {
                            $q->where('transaction_type', 'sell');
                        });
                    });
                }
            })
            ->when($r->filled('active'), function ($q) use ($r) {
                if ($r->boolean('active')) {
                    $q->where('active', true);
                } else {
                    $q->where('active', false);
                }
            })
            ->orderBy('number');
            if ($r->filled('paginate')) {
                $tubes = $_tubes->paginate($r->integer('paginate'));
            } else {
                $tubes = $_tubes->get();
            }
            return IndexTubeResource::collection($tubes);
        } catch (\Throwable $th) {
            return Response::internalError($th->getMessage());
        }
    }

    public function barcodeList(Request $r)
    {
        // $user = $r->user();
        // $sites = $user->userSites->pluck('site_id');

        try {
            $tubes = Tube::withAggregate('latestTubeBarcode', 'barcode')
            // ->when($user->level != 0, function ($q) use ($sites) {
            //     $q->whereHas('latestTubeTransaction', function ($q) use ($sites) {
            //         $q->whereIn('site_id', $sites)
            //         ->where(function ($q) {
            //             $q->where(function ($q) {
            //                 $q->where('transaction_type', 'out')
            //                 ->whereNotNull('locationable_type');
            //             })
            //             ->orWhereIn('transaction_type', ['in', 'sell', 'return', 'refill', 'fixing']);
            //         });
            //     });
            // })
            ->whereHas('latestTubeBarcode')
            ->orderBy('latest_tube_barcode_barcode')
            ->get()->pluck('latest_tube_barcode_barcode');
            return Response::successData($tubes);
        } catch (\Throwable $th) {
            return Response::internalError($th->getMessage());
        }
    }

    public function numberList(Request $r)
    {
        // $user = $r->user();
        // $sites = $user->userSites->pluck('site_id');

        try {
            $tubes = Tube::withAggregate('latestTubeBarcode', 'barcode')
            // ->when($user->level != 0, function ($q) use ($sites) {
            //     $q->whereHas('latestTubeTransaction', function ($q) use ($sites) {
            //         $q->whereIn('site_id', $sites)
            //         ->where(function ($q) {
            //             $q->where(function ($q) {
            //                 $q->where('transaction_type', 'out')
            //                 ->whereNotNull('locationable_type');
            //             })
            //             ->orWhereIn('transaction_type', ['in', 'sell', 'return', 'refill', 'fixing']);
            //         });
            //     });
            // })
            ->whereHas('latestTubeBarcode')
            ->orderBy('number')
            ->get();
            return TubeNumberResource::collection($tubes);
        } catch (\Throwable $th) {
            return Response::internalError($th->getMessage());
        }
    }

    public function detail(Request $r, string $uid)
    {
        // $user = $r->user();
        // $sites = $user->userSites->pluck('site_id');
        $tube = Tube::where('uid', $uid)
        // ->when($user->level != 0, function ($q) use ($sites) {
        //     $q->whereHas('latestTubeTransaction', function ($q) use ($sites) {
        //         $q->whereIn('site_id', $sites)
        //         ->where(function ($q) {
        //             $q->where(function ($q) {
        //                 $q->where('transaction_type', 'out')
        //                 ->whereNotNull('locationable_type');
        //             })
        //             ->orWhereIn('transaction_type', ['in', 'sell', 'return', 'refill', 'fixing']);
        //         });
        //     });
        // })
        ->firstOrFail();
        return new DetailTubeResource($tube);
    }

    public function create(Request $r)
    {
        $r->validate([
            'number' => 'bail|required|string|unique:tubes,number|max:50',
            'barcode' => 'bail|nullable|string|unique:tube_barcodes,barcode|max:50',
            'type' => 'bail|required|in:medical,industry',
            'content' => 'bail|required|exists:tube_content_types,uid',
            'own' => 'bail|required|boolean',
            'active' => 'bail|required|boolean',
            'photo' => 'bail|required_with:barcode|image|mimes:png,jpg,jpeg|max:10240'
        ], [
            'number.required' => 'Masukkan nomor tabung',
            'number.unique' => 'Nomor tabung sudah digunakan',
            'number.max' => 'Nomor tabung maksimal 50 karakter',
            'barcode.unique' => 'Kode barcode sudah digunakan',
            'barcode.max' => 'Barcode maksimal 50 karakter',
            'type.required' => 'Tentukan jenis tabung',
            'content.required' => 'Tentukan isi tabung',
            'own.required' => 'Tentukan pemilik tabung',
            'active.required' => 'Tentukan status tabung',
            'photo.required_with' => 'Masukkan foto tabung',
            'photo.mimes' => 'Format foto tidak valid. Gunakan format png atau jpg',
            'photo.max' => 'Ukuran foto maksimal 10MB'
        ]);

        DB::beginTransaction();
        try {
            $tube = new Tube;
            $tube->number = $r->input('number');
            $tube->type = $r->input('type');
            $tube->own = $r->input('own');
            $tube->active = $r->input('active');
            $tube->save();

            $content = new TubeContent;
            $content->tube()->associate($tube);
            $content->tubeContentType()->associate(TubeContentType::where('uid', $r->input('content'))->first());
            $content->save();

            if ($r->filled('barcode')) {
                $tubeBarcode = new TubeBarcode;
                $tubeBarcode->tube()->associate($tube);
                $tubeBarcode->barcode = $r->input('barcode');
                $tubeBarcode->save();
                
                $optImage = ImageCompress::compress(
                    $r->file('photo'),
                    maxDimension: 2048,
                    quality: 85
                );
                $_photo = Storage::disk('images')->put('tube', $optImage);
                $photo = new Image;
                $photo->imageable()->associate($tubeBarcode);
                $photo->path = $_photo;
                $photo->type = 'tube';
                $photo->save();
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
        // $user = $r->user();
        // $sites = $user->userSites->pluck('site_id');
        $tube = Tube::where('uid', $uid)
        // ->when($user->level != 0, function ($q) use ($sites) {
        //     $q->whereHas('latestTubeTransaction', function ($q) use ($sites) {
        //         $q->whereIn('site_id', $sites)
        //         ->where(function ($q) {
        //             $q->where(function ($q) {
        //                 $q->where('transaction_type', 'out')
        //                 ->whereNotNull('locationable_type');
        //             })
        //             ->orWhereIn('transaction_type', ['in', 'sell', 'return', 'refill', 'fixing']);
        //         });
        //     });
        // })
        ->firstOrFail();
        $r->validate([
            'number' => 'bail|required|string|unique:tubes,number,'.$tube->id.'|max:50',
            'barcode' => 'bail|nullable|string|unique:tube_barcodes,barcode,'.$tube->latestTubeBarcode->id.'|max:50',
            'type' => 'bail|required|in:medical,industry',
            'content' => 'bail|required|exists:tube_content_types,uid',
            'own' => 'bail|required|boolean',
            'active' => 'bail|required|boolean',
            'photo' => 'bail|nullable|image|mimes:png,jpg,jpeg|max:10240'
        ], [
            'number.required' => 'Masukkan nomor tabung',
            'number.unique' => 'Nomor tabung sudah digunakan',
            'number.max' => 'Nomor tabung maksimal 50 karakter',
            'barcode.unique' => 'Kode barcode sudah digunakan',
            'barcode.max' => 'Barcode maksimal 50 karakter',
            'type.required' => 'Tentukan jenis tabung',
            'content.required' => 'Tentukan isi tabung',
            'own.required' => 'Tentukan pemilik tabung',
            'active.required' => 'Tentukan status tabung',
            'photo.mimes' => 'Format foto tidak valid. Gunakan format png atau jpg',
            'photo.max' => 'Ukuran foto maksimal 10MB'
        ]);

        DB::beginTransaction();
        try {
            $tube->number = $r->input('number');
            $tube->type = $r->input('type');
            $tube->own = $r->input('own');
            $tube->active = $r->input('active');
            $tube->save();

            $tubeContent = TubeContentType::where('uid', $r->input('content'))->first();
            $currentContent = $tube->latestTubeContent->tubeContentType;
            if ($tubeContent->isNot($currentContent)) {
                $content = new TubeContent;
                $content->tube()->associate($tube);
                $content->tubeContentType()->associate($tubeContent);
                $content->save();
            }

            if ($r->filled('barcode')) {
                if ($tube->barcode != $r->input('barcode')) {
                    $tubeBarcode = new TubeBarcode;
                    $tubeBarcode->tube()->associate($tube);
                    $tubeBarcode->barcode = $r->input('barcode');
                    $tubeBarcode->save();

                    if (!$r->hasFile('photo')) {
                        return Response::validation([
                            'photo' => ['Masukkan foto tabung yang baru']
                        ]);
                    }

                    $optImage = ImageCompress::compress(
                        $r->file('photo'),
                        maxDimension: 2048,
                        quality: 85
                    );
                    $_photo = Storage::disk('images')->put('tube', $optImage);
                    $photo = new Image;
                    $photo->imageable()->associate($tubeBarcode);
                    $photo->path = $_photo;
                    $photo->type = 'tube';
                    $photo->save();
                } else {
                    $currentBarcode = $tube->latestTubeBarcode;
                    if ($r->hasFile('photo')) {
                        if ($currentBarcode->photo) {
                            $currentBarcode->photo->delete();
                        }
                        $reqImg = $r->file('photo');
                        $optImage = ImageCompress::compress(
                            $reqImg,
                            maxDimension: 2048,
                            quality: 85
                        );
                        $_photo = Storage::disk('images')->put('tube', $optImage);
                        $photo = new Image;
                        $photo->imageable()->associate($currentBarcode);
                        $photo->path = $_photo;
                        $photo->type = 'tube';
                        $photo->save();
                    }
                }
            }

            DB::commit();
            return Response::created();
        } catch (\Throwable $th) {
            DB::rollBack();
            return Response::internalError($th->getMessage());
        }
    }

    public function activate(Request $r, string $uid)
    {
        // $user = $r->user();
        // $sites = $user->userSites->pluck('site_id');
        $tube = Tube::where('uid', $uid)
        // ->when($user->level != 0, function ($q) use ($sites) {
        //     $q->whereHas('latestTubeTransaction', function ($q) use ($sites) {
        //         $q->whereIn('site_id', $sites)
        //         ->where(function ($q) {
        //             $q->where(function ($q) {
        //                 $q->where('transaction_type', 'out')
        //                 ->whereNotNull('locationable_type');
        //             })
        //             ->orWhereIn('transaction_type', ['in', 'sell', 'return', 'refill', 'fixing']);
        //         });
        //     });
        // })
        ->firstOrFail();
        DB::beginTransaction();
        try {
            $tube->active = true;
            $tube->save();
            DB::commit();
            return Response::updated();
        } catch (\Throwable $th) {
            DB::rollBack();
            return Response::internalError($th->getMessage());
        }
    }

    public function deactivate(Request $r, string $uid)
    {
        // $user = $r->user();
        // $sites = $user->userSites->pluck('site_id');
        $tube = Tube::where('uid', $uid)
        // ->when($user->level != 0, function ($q) use ($sites) {
        //     $q->whereHas('latestTubeTransaction', function ($q) use ($sites) {
        //         $q->whereIn('site_id', $sites)
        //         ->where(function ($q) {
        //             $q->where(function ($q) {
        //                 $q->where('transaction_type', 'out')
        //                 ->whereNotNull('locationable_type');
        //             })
        //             ->orWhereIn('transaction_type', ['in', 'sell', 'return', 'refill', 'fixing']);
        //         });
        //     });
        // })
        ->firstOrFail();
        DB::beginTransaction();
        try {
            $tube->active = false;
            $tube->save();
            DB::commit();
            return Response::updated();
        } catch (\Throwable $th) {
            DB::rollBack();
            return Response::internalError($th->getMessage());
        }
    }

    public function delete(Request $r, string $uid)
    {
        // $user = $r->user();
        // $sites = $user->userSites->pluck('site_id');
        $tube = Tube::where('uid', $uid)
        // ->when($user->level != 0, function ($q) use ($sites) {
        //     $q->whereHas('latestTubeTransaction', function ($q) use ($sites) {
        //         $q->whereIn('site_id', $sites)
        //         ->where(function ($q) {
        //             $q->where(function ($q) {
        //                 $q->where('transaction_type', 'out')
        //                 ->whereNotNull('locationable_type');
        //             })
        //             ->orWhereIn('transaction_type', ['in', 'sell', 'return', 'refill', 'fixing']);
        //         });
        //     });
        // })
        ->firstOrFail();
        DB::beginTransaction();
        try {
            if ($tube->transactionItems()->exists() || $tube->supplierTransactionItems()->exists()) {
                return Response::error(__('message.delete_fail_has_relationship'), 403);
            }
            $tube->delete();
            DB::commit();
            return Response::deleted();
        } catch (\Throwable $th) {
            DB::rollBack();
            return Response::internalError($th->getMessage());
        }
    }

    public function export(Request $r)
    {
        // $user = $r->user();
        // $sites = $user->userSites->pluck('site_id');
        $r->validate([
            'search' => 'bail|nullable|string|max:50',
            'content' => 'bail|nullable|string',
            'type' => 'bail|nullable|string',
            'own' => 'bail|nullable|boolean',
            'active' => 'bail|nullable|boolean',
        ]);

        try {
            $_tubes = Tube::when($r->input('search'), function ($q, $search) {
                $q->where(function ($q) use ($search) {
                    $q->where('number', 'like', '%'.$search.'%')
                    ->orWhereRelation('latestTubeBarcode', 'barcode', 'like', '%'.$search.'%');
                });
            })
            // ->when($user->level != 0, function ($q) use ($sites) {
            //     $q->whereHas('latestTubeTransaction', function ($q) use ($sites) {
            //         $q->whereIn('site_id', $sites)
            //         ->where(function ($q) {
            //             $q->where(function ($q) {
            //                 $q->where('transaction_type', 'out')
            //                 ->whereNotNull('locationable_type');
            //             })
            //             ->orWhereIn('transaction_type', ['in', 'sell', 'return', 'refill', 'fixing']);
            //         });
            //     });
            // })
            ->when($r->input('content'), function ($q, $content) {
                $q->whereRelation('latestTubeContent.tubeContentType', 'uid', $content);
            })
            ->when($r->input('type'), function ($q, $type) {
                $q->where('type', $type);
            })
            ->when($r->filled('own'), function ($q) use ($r) {
                if ($r->boolean('own')) {
                    $q->where('own', true)
                    ->whereDoesntHave('tubeTransactions', function ($q) {
                        $q->where('transaction_type', 'sell');
                    });
                } else {
                    $q->where(function ($q) {
                        $q->where('own', false)
                        ->orWhereHas('tubeTransactions', function ($q) {
                            $q->where('transaction_type', 'sell');
                        });
                    });
                }
            })
            ->when($r->filled('active'), function ($q) use ($r) {
                if ($r->boolean('active')) {
                    $q->where('active', true);
                } else {
                    $q->where('active', false);
                }
            })
            ->orderBy('number')
            ->get();
            return (new TubeExcelExport($_tubes))->download();
        } catch (\Throwable $th) {
            return Response::internalError($th->getMessage());
        }
    }
}
