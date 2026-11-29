<?php

namespace iEducar\Packages\AdvancedReports\Providers;

use App\Support\PublicModuleRegistry;
use iEducar\Packages\AdvancedReports\Console\Commands\AdvancedReportsTestCommand;
use iEducar\Packages\AdvancedReports\Console\Commands\AdvancedReportsFlushMenusCommand;
use iEducar\Packages\AdvancedReports\Console\Commands\AdvancedReportsDeployCheckCommand;
use iEducar\Packages\AdvancedReports\Http\Middleware\EnsureAdvancedReportsMenu;
use Illuminate\Support\ServiceProvider;

class AdvancedReportsProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/advanced-reports.php',
            'advanced-reports'
        );

        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'advanced-reports');
    }

    public function boot(): void
    {
        PublicModuleRegistry::register('advanced-reports-validar', [
            'titulo' => (string) config('advanced-reports.public.titulo', 'Validar documento'),
            'descricao' => (string) config(
                'advanced-reports.public.descricao',
                'Confira se um documento emitido pela SME é autêntico — use o QR Code ou digite o código impresso no rodapé.'
            ),
            'url' => static fn (): string => url((string) config('advanced-reports.public.url', '/documentos/validar')),
            'icone' => 'fa-qrcode',
            'css_class' => 'document-validate',
            'aparecer_na_home' => (bool) config('advanced-reports.public.aparecer_na_home', true),
            'ordem' => (int) config('advanced-reports.public.ordem', 1),
            'destaque_home' => true,
            'cor' => '#0e7f6c',
            'periodo' => 'Permanente',
            'regra' => 'Público · sem login',
        ]);

        if ($this->app->runningInConsole()) {
            $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');
            $this->commands([
                AdvancedReportsTestCommand::class,
                AdvancedReportsFlushMenusCommand::class,
                AdvancedReportsDeployCheckCommand::class,
            ]);
        }

        $this->loadRoutesFrom(__DIR__ . '/../../routes/web.php');

        // Middleware para garantir menu lateral/superior nas rotas do pacote
        $this->app['router']->aliasMiddleware('ieducar.advanced-reports.menu', EnsureAdvancedReportsMenu::class);

        // Publicação de assets (CSS) e config do pacote
        $this->publishes([
            __DIR__ . '/../../resources/assets/css/advanced-reports.css' => public_path('css/advanced-reports.css'),
        ], 'advanced-reports-assets');

        $this->publishes([
            __DIR__ . '/../../config/advanced-reports.php' => config_path('advanced-reports.php'),
        ], 'advanced-reports-config');
    }
}
