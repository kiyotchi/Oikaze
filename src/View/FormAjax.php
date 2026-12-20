<?php

declare(strict_types=1);

namespace Oikaze\View;

/**
 * Dependency-free vanilla JS for Ajax validation (M16).
 *
 * Usage in a view (one line; works for generated CRUD and hand-written forms):
 *   <form method="post" action="/posts/create" data-oikaze-form>
 *       ...
 *       <?= \Oikaze\Web\Html::firstError($item, 'title') ?>  <!-- [data-error="title"] -->
 *   </form>
 *   <?= \Oikaze\View\FormAjax::script() ?>
 *
 * On field blur/change the form is serialized (FormData) and POSTed to the
 * form's action with `X-Requested-With: XMLHttpRequest`; the JSON response
 * (attribute => messages, or `{"": ""}` when valid) updates `[data-error]`
 * nodes in place. The submit button still performs a normal POST.
 */
final class FormAjax
{
    public static function script(): string
    {
        $js = <<<'JS'
(function () {
    if (window.__oikazeFormAjaxLoaded) {
        return;
    }
    window.__oikazeFormAjaxLoaded = true;

    function errorNode(form, key) {
        var nodes = form.querySelectorAll('[data-error]');
        for (var i = 0; i < nodes.length; i++) {
            if (nodes[i].getAttribute('data-error') === key) {
                return nodes[i];
            }
        }
        return null;
    }

    function clearErrors(form) {
        var nodes = form.querySelectorAll('[data-error]');
        for (var i = 0; i < nodes.length; i++) {
            nodes[i].textContent = '';
        }
    }

    function applyErrors(form, data) {
        clearErrors(form);
        if (!data || typeof data !== 'object') {
            return;
        }
        for (var key in data) {
            if (!Object.prototype.hasOwnProperty.call(data, key) || key === '') {
                continue;
            }
            var node = errorNode(form, key);
            if (!node) {
                continue;
            }
            var value = data[key];
            var message = Array.isArray(value)
                ? (value.length > 0 ? String(value[0]) : '')
                : (value === null || typeof value === 'undefined' ? '' : String(value));
            node.textContent = message;
        }
    }

    function init(form) {
        if (form.getAttribute('data-oikaze-form-ajax') === '1') {
            return;
        }
        form.setAttribute('data-oikaze-form-ajax', '1');

        var sequence = 0;

        function validate() {
            var action = form.getAttribute('action') || window.location.href;
            var method = (form.getAttribute('method') || 'POST').toUpperCase();
            if (method === 'GET') {
                return;
            }
            var token = ++sequence;
            var body;
            try {
                body = new FormData(form);
            } catch (e) {
                return;
            }

            fetch(action, {
                method: method,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: body,
                credentials: 'same-origin'
            }).then(function (response) {
                if (!response.ok) {
                    return null;
                }
                return response.json();
            }).then(function (data) {
                if (token !== sequence || data === null || typeof data === 'undefined') {
                    return;
                }
                applyErrors(form, data);
            }).catch(function () {
                // network / parse errors are ignored: submit still does a normal POST
            });
        }

        function onFieldEvent(event) {
            var target = event.target;
            if (!target || !target.name || target.name === '_csrf') {
                return;
            }
            var tag = (target.tagName || '').toLowerCase();
            if (tag === 'button' || tag === 'submit') {
                return;
            }
            validate();
        }

        form.addEventListener('focusout', onFieldEvent);
        form.addEventListener('change', onFieldEvent);
    }

    function initAll() {
        var forms = document.querySelectorAll('form[data-oikaze-form]');
        for (var i = 0; i < forms.length; i++) {
            init(forms[i]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
JS;

        return "<script>\n" . $js . "\n</script>\n";
    }
}
