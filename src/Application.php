<?php
declare(strict_types=1);

namespace App;

use App\Policy\RequestPolicy;
use Authentication\AuthenticationService;
use Authentication\AuthenticationServiceInterface;
use Authentication\AuthenticationServiceProviderInterface;
use Authentication\Identifier\PasswordIdentifier;
use Authentication\Middleware\AuthenticationMiddleware;
use Authorization\AuthorizationService;
use Authorization\AuthorizationServiceInterface;
use Authorization\AuthorizationServiceProviderInterface;
use Authorization\Exception\ForbiddenException;
use Authorization\Middleware\AuthorizationMiddleware;
use Authorization\Middleware\RequestAuthorizationMiddleware;
use Authorization\Policy\MapResolver;
use Cake\Core\Configure;
use Cake\Datasource\FactoryLocator;
use Cake\Error\Middleware\ErrorHandlerMiddleware;
use Cake\Http\BaseApplication;
use Cake\Http\Middleware\BodyParserMiddleware;
use Cake\Http\Middleware\CsrfProtectionMiddleware;
use Cake\Http\MiddlewareQueue;
use Cake\Http\ServerRequest;
use Cake\ORM\Locator\TableLocator;
use Cake\Routing\Middleware\AssetMiddleware;
use Cake\Routing\Middleware\RoutingMiddleware;
use Cake\Routing\Router;
use Psr\Http\Message\ServerRequestInterface;

/**
 * @extends \Cake\Http\BaseApplication<\App\Application>
 */
class Application extends BaseApplication implements
    AuthenticationServiceProviderInterface,
    AuthorizationServiceProviderInterface
{
    public function bootstrap(): void
    {
        parent::bootstrap();

        FactoryLocator::add(
            'Table',
            (new TableLocator())->allowFallbackClass(false),
        );
    }

    public function middleware(MiddlewareQueue $middlewareQueue): MiddlewareQueue
    {
        $middlewareQueue
            ->add(new ErrorHandlerMiddleware(Configure::read('Error'), $this))
            ->add(new AssetMiddleware([
                'cacheTime' => Configure::read('Asset.cacheTime'),
            ]))
            ->add(new RoutingMiddleware($this))
            ->add(new BodyParserMiddleware())
            ->add(new CsrfProtectionMiddleware([
                'httponly' => true,
            ]))
            // Prijava korisnika
            ->add(new AuthenticationMiddleware($this))
            // Prava pristupa: editor sve, viewer samo pregled (vidi App\Policy\RequestPolicy)
            ->add(new AuthorizationMiddleware($this, [
                'requireAuthorizationCheck' => false,
            ]))
            ->add(new RequestAuthorizationMiddleware([
                'unauthorizedHandler' => [
                    'className' => 'Authorization.CakeRedirect',
                    'url' => ['controller' => 'Assets', 'action' => 'index'],
                    'exceptions' => [ForbiddenException::class],
                    'queryParam' => null,
                ],
            ]));

        return $middlewareQueue;
    }

    public function getAuthenticationService(ServerRequestInterface $request): AuthenticationServiceInterface
    {
        $service = new AuthenticationService([
            'unauthenticatedRedirect' => Router::url(['controller' => 'Users', 'action' => 'login']),
            'queryParam' => 'redirect',
        ]);

        // Samo aktivni korisnici se mogu prijaviti i ostati prijavljeni
        $resolver = [
            'className' => 'Authentication.Orm',
            'userModel' => 'Users',
            'finder' => 'active',
        ];

        // Korisnik se iz baze čita na svakom zahtjevu, pa promjena uloge
        // ili deaktivacija važi odmah, bez ponovne prijave.
        $service->loadAuthenticator('Authentication.PrimaryKeySession', [
            'identifier' => [
                'className' => 'Authentication.Token',
                'tokenField' => 'id',
                'dataField' => 'key',
                'resolver' => $resolver,
            ],
        ]);

        $fields = [
            PasswordIdentifier::CREDENTIAL_USERNAME => 'username',
            PasswordIdentifier::CREDENTIAL_PASSWORD => 'password',
        ];
        $service->loadAuthenticator('Authentication.Form', [
            'identifier' => [
                'className' => 'Authentication.Password',
                'fields' => $fields,
                'resolver' => $resolver,
            ],
            'fields' => $fields,
            'loginUrl' => Router::url(['controller' => 'Users', 'action' => 'login']),
        ]);

        return $service;
    }

    public function getAuthorizationService(ServerRequestInterface $request): AuthorizationServiceInterface
    {
        $resolver = new MapResolver();
        $resolver->map(ServerRequest::class, RequestPolicy::class);

        return new AuthorizationService($resolver);
    }
}
