<?php

declare(strict_types=1);

namespace App\Infrastructure\Composition;

use App\Application\Port\CategoryRepository;
use App\Application\Port\Clock;
use App\Application\Port\EquipmentRepository;
use App\Application\Port\LoanRepository;
use App\Application\Port\PasswordHasher;
use App\Application\Port\PhotoStorage;
use App\Application\Port\ReportRepository;
use App\Application\Port\TeacherRepository;
use App\Application\Port\TokenIssuer;
use App\Application\Port\TransactionManager;
use App\Application\Port\UserRepository;
use App\Infrastructure\Persistence\EloquentCategoryRepository;
use App\Infrastructure\Persistence\EloquentEquipmentRepository;
use App\Infrastructure\Persistence\EloquentLoanRepository;
use App\Infrastructure\Persistence\EloquentReportRepository;
use App\Infrastructure\Persistence\EloquentTeacherRepository;
use App\Infrastructure\Persistence\EloquentTransactionManager;
use App\Infrastructure\Persistence\EloquentUserRepository;
use App\Infrastructure\Security\Argon2idHasher;
use App\Infrastructure\Security\JwtTokenIssuer;
use App\Infrastructure\Storage\LocalPhotoStorage;
use App\Infrastructure\Time\SystemClock;
use Illuminate\Support\ServiceProvider;

/**
 * El **único** punto de composición (architecture §3, Art. III): une cada puerto de la aplicación con
 * su adaptador de infraestructura. Fuera de aquí no se instancia infraestructura (A-3); los servicios
 * de caso de uso reciben los puertos por el contenedor sin saber qué adaptador los cumple (DIP, LSP).
 * En pruebas de aplicación se enlazan los dobles en memoria en vez de estos adaptadores.
 */
final class PortBindingsServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> puerto => adaptador */
    public array $bindings = [
        EquipmentRepository::class => EloquentEquipmentRepository::class,
        LoanRepository::class => EloquentLoanRepository::class,
        TeacherRepository::class => EloquentTeacherRepository::class,
        UserRepository::class => EloquentUserRepository::class,
        CategoryRepository::class => EloquentCategoryRepository::class,
        ReportRepository::class => EloquentReportRepository::class,
        TransactionManager::class => EloquentTransactionManager::class,
        PasswordHasher::class => Argon2idHasher::class,
        PhotoStorage::class => LocalPhotoStorage::class,
        Clock::class => SystemClock::class,
    ];

    public function register(): void
    {
        // El emisor de token necesita el secreto y la vigencia del entorno (Art. IX): se arma a mano.
        $this->app->singleton(TokenIssuer::class, function (): JwtTokenIssuer {
            /** @var \Illuminate\Contracts\Config\Repository $config */
            $config = $this->app->make('config');

            return new JwtTokenIssuer(
                (string) $config->get('jwt.secret'),
                (int) $config->get('jwt.ttl'),
                (string) $config->get('jwt.algo', 'HS256'),
            );
        });
    }
}
