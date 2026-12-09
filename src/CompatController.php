<?php

namespace nonini\IcingaWeb2;

use ipl\Html\Html;
use nonini\IcingaWeb2\Controller\Extension\AutoRefreshHelper;
use nonini\IcingaWeb2\Controller\Extension\ConfigHelper;
use nonini\IcingaWeb2\Exception\NiceError;
use nonini\Translation\StaticTranslator;
use nonini\Translation\TranslationHelper;
use nonini\IcingaWeb2\Controller\Extension\ControlsAndContentHelper;
use nonini\IcingaWeb2\Widget\ControlsAndContent;
use nonini\IcingaWeb2\Zf1\SimpleViewRenderer;
use GuzzleHttp\Psr7\ServerRequest;
use Icinga\Application\Benchmark;
use Icinga\Application\Icinga;
use Icinga\Application\Modules\Manager;
use Icinga\Application\Modules\Module;
use Icinga\Authentication\Auth;
use Icinga\Exception\ProgrammingError;
use Icinga\File\Pdf;
use Icinga\Security\SecurityException;
use Icinga\Web\Session;
use Icinga\Web\UrlParams;
use Icinga\Web\Url as WebUrl;
use Icinga\Web\Window;
use InvalidArgumentException;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use Zend_Controller_Action;
use Zend_Controller_Action_HelperBroker as ZfHelperBroker;
use Zend_Controller_Request_Abstract as ZfRequest;
use Zend_Controller_Response_Abstract as ZfResponse;
use Zend_Layout;

/**
 * Class CompatController
 * @method \Icinga\Web\Request getRequest() {
 *     {@inheritdoc}
 *     @return  \Icinga\Web\Request
 * }
 *
 * @method \Icinga\Web\Response getResponse() {
 *     {@inheritdoc}
 *     @return  \Icinga\Web\Response
 * }
 */
class CompatController extends Zend_Controller_Action implements ControlsAndContent
{
    use AutoRefreshHelper;
    use ControlsAndContentHelper;
    use ConfigHelper;
    use TranslationHelper;

    private const WINDOW_ID_HEADER = 'X-Icinga-WindowId';

    /**
     * Whether the controller requires the user to be authenticated
     *
     * Not typed, as there are already controllers overriding this
     *
     * @var bool
     */
    protected $requiresAuthentication = true;
    protected string $applicationName = 'Icinga Web';

    private ?Auth $auth = null;
    private ?Module $module = null;
    private ?Window $window = null;
    private ?string $windowId = null;
    private Zend_Layout $layout;

    protected SimpleViewRenderer $viewRenderer;
    protected UrlParams $params;

    private ?string $moduleName = null;
    private string $xhrLayout = 'inline';
    private string $innerLayout = 'body'; // The inner layout (inside the body) to use

    private bool $reloadCss = false;
    private bool $rerenderLayout = false;
    protected bool $compactView = false;

    /**
     * The constructor starts benchmarking, loads the configuration and sets
     * other useful controller properties
     *
     * @param ZfRequest $request
     * @param ZfResponse $response
     * @param array $invokeArgs Any additional invocation arguments
     * @throws SecurityException
     */
    public function __construct(
        ZfRequest $request,
        ZfResponse $response,
        array $invokeArgs = []
    ) {
        /** @var \Icinga\Web\Request $request */
        /** @var \Icinga\Web\Response $response */
        $this->setRequest($request)
            ->setResponse($response)
            ->_setInvokeArgs($invokeArgs);

        $this->prepareViewRenderer();
        $this->_helper = new ZfHelperBroker($this);

        $this->handlerBrowserWindows();
        $this->initializeTranslator();
        $this->initializeLayout();

        $url = $this->url();
        $this->params = $url->getParams();
        if ($this->params->get('view') === 'compact') {
            $url->shift('view');
            $this->compactView = true;
        }
        if ($url->shift('showCompact')) {
            $this->compactView = true;
        }
        $this->view->compact = $this->compactView;

        $this->checkPermissionBasics();
        Benchmark::measure('Ready to initialize the controller');
        $this->prepareInit();
        $this->init();
    }

    protected function initializeLayout()
    {
        $url = $this->url();
        $layout = $this->layout = $this->_helper->layout();
        $layout->isIframe = $url->shift('isIframe');
        $layout->showFullscreen = $url->shift('showFullscreen');
        $layout->moduleName = $this->getModuleName();
        if ($this->rerenderLayout = (bool) $url->shift('renderLayout')) {
            $this->xhrLayout = $this->innerLayout;
        }
        if ($url->shift('_disableLayout')) {
            $this->layout->disableLayout();
        }
    }

    /**
     * Prepare controller initialization
     *
     * As it should not be required for controllers to call the parent's init() method,
     * base controllers should use prepareInit() in order to prepare the controller
     * initialization.
     *
     * @see \Zend_Controller_Action::init() For the controller initialization method.
     */
    protected function prepareInit()
    {
    }

    public function getModuleName(): string
    {
        if ($this->moduleName === null) {
            $this->moduleName = $this->getRequest()->getModuleName();
        }

        return $this->moduleName;
    }

    protected function setModuleName(string $name): self
    {
        $this->moduleName = $name;

        return $this;
    }

    /**
     * Return this controller's module
     *
     * @codingStandardsIgnoreStart
     */
    public function Module(): Module
    {
        // @codingStandardsIgnoreEnd
        if ($this->module === null) {
            try {
                $this->module = Icinga::app()->getModuleManager()->getModule($this->getModuleName());
            } catch (ProgrammingError $e) {
                throw new RuntimeException($e->getMessage(), $e->getCode(), $e);
            }
        }

        return $this->module;
    }

    /**
     * @codingStandardsIgnoreStart
     */
    public function Window(): Window
    {
        // @codingStandardsIgnoreEnd
        if ($this->window === null) {
            if (!$this->isXhr()) {
                if ($this->windowId === null) {
                    $this->layout->autorefreshInterval = '0.1';
                    throw new NiceError('Window ID check', Html::tag('h1', 'Redirecting...'));
                }
            }
            $this->window = new Window(
                $this->getRequestHeader(self::WINDOW_ID_HEADER, Window::UNDEFINED)
            );
        }
        return $this->window;
    }

    protected function handlerBrowserWindows(): void
    {
        if ($this->isXhr()) {
            $id = $this->getRequestHeader(self::WINDOW_ID_HEADER, Window::UNDEFINED);

            if ($id === Window::UNDEFINED) {
                $id = Window::generateId();
                $this->window = new Window($id);
                $this->windowId = $id;
                $this->getResponse()->setHeader(self::WINDOW_ID_HEADER, $id);
            } else {
                $this->windowId = $id;
            }
        }
    }

    protected function getServerRequest(): ServerRequestInterface
    {
        return ServerRequest::fromGlobals();
    }

    protected function getRequestHeader($key, $default = null)
    {
        try {
            $value = $this->getRequest()->getHeader($key);
        } catch (\Zend_Controller_Request_Exception $e) {
            throw new InvalidArgumentException($e->getMessage(), $e->getCode(), $e);
        }

        if ($value === null) {
            return $default;
        } else {
            return $value;
        }
    }

    /**
     * @throws SecurityException
     */
    protected function checkPermissionBasics(): void
    {
        $request = $this->getRequest();
        if ($this->requiresLogin()) {
            if (! $request->isXmlHttpRequest() && $request->isApiRequest()) {
                Auth::getInstance()->challengeHttp();
            }
            $this->redirectToLogin(Url::fromRequest());
        }
        if (
            ($this->Auth()->isAuthenticated() || $this->requiresLogin())
            && $this->getFrontController()->getDefaultModule() !== $this->getModuleName()
        ) {
            $this->assertPermission(Manager::MODULE_PERMISSION_NS . $this->getModuleName());
        }
    }

    protected function initializeTranslator(): void
    {
        $moduleName = $this->getModuleName();
        $domain = $moduleName !== 'default' ? $moduleName : 'icinga';
        $this->view->translationDomain = $domain;
        StaticTranslator::set(new Translator($domain));
    }

    public function init()
    {
        // Hint: we intentionally do not call our parent's init() method
    }

    /**
     * Get the authentication manager
     *
     * @codingStandardsIgnoreStart
     */
    public function Auth(): Auth
    {
        // @codingStandardsIgnoreEnd
        return $this->auth ??= Auth::getInstance();
    }

    /**
     * Whether the current user has the given permission
     */
    public function hasPermission(string $permission): bool
    {
        return $this->Auth()->hasPermission($permission);
    }

    /**
     * Assert that the current user has the given permission
     *
     * @param   string  $permission     Name of the permission
     *
     * @throws  SecurityException       If the current user lacks the given permission
     */
    public function assertPermission(string $permission): void
    {
        if (! $this->Auth()->isAuthenticated()) {
            // trigger login for controllers with $requiresAuthentication = false, and assertPermission afterwards
            // Usually this affects Controllers who want to check Bearer Tokens first
            $this->redirectToLogin(Url::fromRequest());
        }
        if (! $this->Auth()->hasPermission($permission)) {
            throw new SecurityException('No permission for %s', $permission);
        }
    }

    /**
     * Return restriction information for an (optionally) authenticated user
     */
    public function getRestrictions(string $name): array
    {
        return $this->Auth()->getRestrictions($name);
    }

    /**
     * Check whether the controller requires a login. That is when the controller requires authentication and the
     * user is currently not authenticated
     */
    protected function requiresLogin(): bool
    {
        if (! $this->requiresAuthentication) {
            return false;
        }

        return ! $this->Auth()->isAuthenticated();
    }

    public function prepareViewRenderer(): void
    {
        $this->viewRenderer = new SimpleViewRenderer();
        $this->viewRenderer->replaceZendViewRenderer();
        $this->view = $this->viewRenderer->view;
    }

    public function getViewRenderer(): SimpleViewRenderer
    {
        return $this->viewRenderer;
    }

    /**
     * @param WebUrl|string $url
     * @return never
     */
    protected function redirectXhr($url): void
    {
        if (! $url instanceof WebUrl) {
            $url = Url::fromPath($url);
        }
        $this->prepareXhrResponseHeaders();
        $this->shutdownSession();

        $this->getResponse()
            ->setHeader('X-Icinga-Redirect', rawurlencode($url->getAbsoluteUrl()))
            ->sendHeaders();

        exit;
    }

    /**
     * Detect whether the current request requires changes in the layout and apply them before rendering
     *
     * @see Zend_Controller_Action::postDispatch()
     */
    public function postDispatch()
    {
        Benchmark::measure('Action::postDispatch()');

        $layout = $this->layout;
        $req = $this->getRequest();
        $layout->innerLayout = $this->innerLayout;

        if ($layout->isEnabled() && $this->benchmarkShouldBeShown()) {
            $layout->benchmark = $this->renderBenchmark();
        }
        if ($this->autorefreshHasBeenDisabled()) {
            $this->disableAutoRefresh();
        }

        if ($req->getParam('error_handler') === null && $req->getParam('format') === 'pdf') {
            $this->shutdownSession();
            $this->sendAsPdf();
            return;
        }

        if ($this->isXhr()) {
            $this->postDispatchXhr();
        }

        $this->shutdownSession();
    }

    public function postDispatchXhr(): void
    {
        $this->layout->setLayout($this->xhrLayout);
        $this->prepareXhrResponseHeaders();
    }

    /**
     * Redirect to login
     *
     * XHR will always redirect to __SELF__ if an URL to redirect to after successful login is set. __SELF__ instructs
     * JavaScript to redirect to the current window's URL if it's an auto-refresh request or to redirect to the URL
     * which required login if it's not an auto-refreshing one.
     *
     * XHR will respond with HTTP status code 403 Forbidden.
     *
     * @param   Url|string  $redirect   URL to redirect to after successful login
     */
    protected function redirectToLogin($redirect = null): void
    {
        $login = Url::fromPath('authentication/login');
        if ($this->isXhr()) {
            if ($redirect !== null) {
                $login->setParam('redirect', '__SELF__');
            }

            $this->_response->setHttpResponseCode(403);
        } elseif ($redirect !== null) {
            if (! $redirect instanceof Url) {
                $redirect = Url::fromPath($redirect);
            }

            if (($relativeUrl = $redirect->getRelativeUrl())) {
                $login->setParam('redirect', $relativeUrl);
            }
        }

        $this->getResponse()->setReloadWindow(true); // IcingaWeb #5126, e5f6fc2
        $this->rerenderLayout()->redirectNow($login);
    }

    protected function sendAsPdf(): void
    {
        $pdf = new Pdf();
        $pdf->renderControllerAction($this);
    }

    /**
     * Render the benchmark
     *
     * @return string Benchmark HTML
     */
    protected function renderBenchmark(): string
    {
        $this->viewRenderer->postDispatch();
        Benchmark::measure('Response ready');
        return Benchmark::renderToHtml()/*
            . '<pre style="height: 16em; vertical-overflow: scroll">'
            . print_r(get_included_files(), 1)
        . '</pre>'*/;
    }

    public function isXhr(): bool
    {
        return $this->getRequest()->isXmlHttpRequest();
    }

    protected function showCompact(): bool
    {
        return $this->compactView;
    }

    protected function redirectHttp($url): void
    {
        if (! $url instanceof Url) {
            $url = Url::fromPath($url);
        }
        $this->shutdownSession();
        $this->_helper->Redirector->gotoUrlAndExit($url->getRelativeUrl());
    }

    /**
     *  Redirect to a specific url, updating the browsers URL field
     *
     *  @param Url|string $url The target to redirect to
     **/
    public function redirectNow($url)
    {
        if ($this->isXhr()) {
            $this->redirectXhr($url);
        } else {
            $this->redirectHttp($url);
        }
    }

    protected function shutdownSession(): void
    {
        $session = Session::getSession();
        if ($session->hasChanged()) {
            $session->write();
        }
    }

    protected function rerenderLayout(): self
    {
        $this->rerenderLayout = true;
        $this->xhrLayout = 'layout';
        return $this;
    }

    protected function reloadCss(): self
    {
        $this->reloadCss = true;
        return $this;
    }

    protected function benchmarkShouldBeShown(): bool
    {
        if ($user = $this->getRequest()->getUser()) {
            return (bool) $user->getPreferences()->getValue('icingaweb', 'show_benchmark', false) === true;
        }

        return false;
    }

    protected function autorefreshHasBeenDisabled(): bool
    {
        if ($user = $this->getRequest()->getUser()) {
            return (bool) $user->getPreferences()->getValue('icingaweb', 'auto_refresh', true) === false;
        }

        return false;
    }

    private function prepareXhrResponseHeaders(): void
    {
        $response = $this->getResponse();
        if ($this->reloadCss) {
            $response->setReloadCss(true);
        }
        if ($this->rerenderLayout) {
            $response->setRerenderLayout();
        }
        if (isset($this->autorefreshInterval)) {
            $response->setAutoRefreshInterval($this->autorefreshInterval);
        }

        if ($this->title) {
            if (preg_match('~[\r\n]~', $this->title)) {
                // TODO: Innocent exception and error log for hack attempts
                throw new InvalidArgumentException('No newlines allowed in page title');
            }
            $title = $this->title . ' :: ' . $this->applicationName;
        } else {
            $title = $this->applicationName;
        }
        $response->setHeader('X-Icinga-Title', rawurlencode($title), true);

        if ($name = $this->getModuleName()) {
            $response->setHeader('X-Icinga-Module', $name, true);
        }
    }
}
