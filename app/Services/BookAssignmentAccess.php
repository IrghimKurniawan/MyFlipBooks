<?php

namespace App\Services;

use App\Models\Book;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BookAssignmentAccess
{
    public function isAdmin(User $user): bool
    {
        return in_array(
            $user->role,
            ['wrm', 'aa'],
            true
        );
    }


    // ============================
    // ACTIVE RECIPIENTS
    // ============================

    public function activeRecipients(array $roles)
    {
        return User::query()

            ->whereIn('role', $roles)

            ->where('is_active', true)

            ->where(function ($q) {

                $q->whereNull('access_expires_at')

                    ->orWhere(
                        'access_expires_at',
                        '>',
                        now()
                    );

            });
    }


    // ============================
    // ACTIVE BOOK ASSIGNMENTS
    // ============================

    public function grants(User $user)
    {
        return DB::table('book_assignments as a')

            ->where('a.recipient_id', $user->id)

            // Cek durasi akses buku

            ->where(function ($q) {

                $q->whereNull('a.expires_at')

                    ->orWhere(
                        'a.expires_at',
                        '>',
                        now()
                    );

            })

            ->where(function ($q) use ($user) {

                // Assignment langsung dari WRM / AA
    
                $q->whereNull('a.parent_id');

                // Assignment dari Pengajar
    
                if ($user->role === 'murid') {

                    $q->orWhereExists(function ($parent) {

                        $parent->selectRaw('1')

                            ->from('book_assignments as p')

                            ->join(
                                'users as teacher',
                                'teacher.id',
                                '=',
                                'p.recipient_id'
                            )

                            ->whereColumn(
                                'p.id',
                                'a.parent_id'
                            )

                            ->whereColumn(
                                'p.book_id',
                                'a.book_id'
                            )

                            ->whereColumn(
                                'p.recipient_id',
                                'a.assigned_by'
                            )

                            ->whereNull('p.parent_id')

                            // Cek masa akses buku pengajar
    
                            ->where(function ($expiry) {

                                $expiry->whereNull('p.expires_at')

                                    ->orWhere(
                                        'p.expires_at',
                                        '>',
                                        now()
                                    );

                            })

                            // Cek akun pengajar
    
                            ->where(
                                'teacher.role',
                                'pengajar'
                            )

                            ->where(
                                'teacher.is_active',
                                true
                            )

                            ->whereNull('teacher.deleted_at')

                            ->where(function ($expiry) {

                                $expiry
                                    ->whereNull(
                                        'teacher.access_expires_at'
                                    )

                                    ->orWhere(
                                        'teacher.access_expires_at',
                                        '>',
                                        now()
                                    );

                            });

                    });

                }

            });
    }


    // ============================
    // AVAILABLE BOOKS
    // ============================

    public function books(User $user)
    {
        $query = Book::query();

        if ($this->isAdmin($user)) {

            return $query;

        }

        abort_unless(
            in_array(
                $user->role,
                ['pengajar', 'murid'],
                true
            ),
            403
        );

        return $query->whereIn(

            'books.id',

            $this->grants($user)
                ->select('a.book_id')

        );
    }


    // ============================
    // AUTHORIZE BOOK ACCESS
    // ============================

    public function authorizeRead(User $user, Book $book): void
    {
        abort_unless(
            $user->hasActiveAccess(),
            403
        );

        abort_unless(

            $this->books($user)
                ->whereKey($book->id)
                ->exists(),

            403,

            'Kamu tidak memiliki akses atau masa akses buku telah berakhir.'

        );
    }
}
