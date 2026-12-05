<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Penjaga halaman.
 * Pemakaian di Routes: ['filter' => 'auth']            -> harus login
 *                      ['filter' => 'auth:admin']      -> hanya admin
 *                      ['filter' => 'auth:dosen,kaprodi'] -> dosen atau kaprodi
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = session()->get('user');

        if (! $user) {
            return redirect()->to('/login')->with('error', 'Silakan login dulu.');
        }

        if (! empty($arguments) && ! in_array($user['role'], $arguments, true)) {
            return service('response')
                ->setStatusCode(403)
                ->setBody(view('errors/forbidden'));
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
