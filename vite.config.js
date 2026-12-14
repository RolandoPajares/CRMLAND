import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';
import { loadEnv } from 'vite';

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');
    const appPath = new URL(env.APP_URL || 'http://localhost').pathname.replace(/\/+$/, '');

    return {
        base: `${appPath}/build/`,
        plugins: lazyPlugins(() => [
            laravel({
                input: [
                    'resources/css/app.css',
                    'resources/js/passkeys.js',
                    'resources/css/modules/asistente.css',
                    'resources/css/modules/calendario.css',
                    'resources/css/modules/comisiones.css',
                    'resources/css/modules/configuracion.css',
                    'resources/css/modules/leads.css',
                    'resources/css/modules/notificaciones.css',
                    'resources/css/modules/panel.css',
                    'resources/css/modules/permisos.css',
                    'resources/css/modules/pipeline.css',
                    'resources/css/modules/perfil.css',
                    'resources/css/modules/propiedades.css',
                    'resources/css/modules/preferencias.css',
                    'resources/css/modules/reportes.css',
                    'resources/css/modules/reservas.css',
                    'resources/css/modules/roles.css',
                    'resources/css/modules/seguridad.css',
                    'resources/css/modules/seguimientos.css',
                    'resources/css/modules/usuarios.css',
                    'resources/css/modules/ventas.css',
                ],
                refresh: true,
                fonts: [
                    bunny('Instrument Sans', {
                        weights: [400, 500, 600],
                        optimizedFallbacks: false,
                    }),
                ],
            }),
            tailwindcss(),
        ]),
        server: {
            cors: true,
            watch: {
                ignored: [
                    '**/.agents/**',
                    '**/.claude/**',
                    '**/.cursor/**',
                    '**/.junie/**',
                    '**/storage/framework/views/**',
                    '**/vendor/**',
                ],
            },
        },
    };
});
