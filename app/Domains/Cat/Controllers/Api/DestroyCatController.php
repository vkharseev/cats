<?php

namespace App\Domains\Cat\Controllers\Api;

use App\Domains\Cat\Contracts\CatDestroyInterface;
use App\Domains\Cat\Models\Cat;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/**
 * API удаления кошки по её id. Успех — пустой 204 No Content.
 */
final class DestroyCatController extends Controller
{
    public function __construct(
        private readonly CatDestroyInterface $cats,
    ) {}

    public function __invoke(Cat $cat): Response
    {
        $this->cats->destroy($cat);

        return response()->noContent();
    }
}
