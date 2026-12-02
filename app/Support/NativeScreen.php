<?php

declare(strict_types=1);
namespace App\Support;

/** Declarative native controls, generated from the same forms as the website. No HTML executes in the app. */
final class NativeScreen
{
    private \DOMXPath $xpath;
    private string $path;
    private int $unnamedField = 0;

    public static function fromHtml(string $html, string $title, string $path): array
    {
        $parser = new self();
        $parser->path = $path;
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><html><body>' . $html . '</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $parser->xpath = new \DOMXPath($dom);
        $parent = $dom->getElementsByTagName('body')->item(0);
        $fragment = parse_url($path, PHP_URL_FRAGMENT);
        if (is_string($fragment) && $fragment !== '') foreach ($parser->xpath->query('//*[@id]') as $element) if ($element->getAttribute('id') === $fragment) { $parent = $element; break; }
        $errors = [];
        foreach ($parser->xpath->query('//*[@role="alert"]') as $element) if (!$element->hasAttribute('hidden')) $errors[] = $parser->text($element);
        return ['kind' => 'screen', 'title' => $title, 'path' => $path, 'errors' => $errors, 'nodes' => $parent instanceof \DOMElement && $parent->tagName === 'form' ? [$parser->form($parent)] : $parser->children($parent)];
    }

    private function children(?\DOMNode $parent): array
    {
        $result = [];
        if (!$parent) return $result;
        foreach ($parent->childNodes as $node) {
            $converted = $this->node($node);
            if ($converted !== null) $result[] = $converted;
        }
        return $result;
    }

    private function text(\DOMNode $node): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $node->textContent));
    }

    private function url(string $url): string
    {
        if ($url === '') return $this->path;
        if ($url[0] === '#' || $url[0] === '?') return (string) parse_url($this->path, PHP_URL_PATH) . $url;
        return $url;
    }

    private function node(\DOMNode $node): ?array
    {
        if ($node instanceof \DOMText) { $text = $this->text($node); return $text === '' ? null : ['kind' => 'text', 'text' => $text]; }
        if (!$node instanceof \DOMElement) return null;
        $tag = strtolower($node->tagName);
        if (in_array($tag, ['script', 'style', 'noscript', 'template', 'svg', 'head'], true)) return null;
        $id = $node->getAttribute('id');
        if (in_array($id, ['submission-validation-summary', 'stand-map-dialog', 'stand-map-modal', 'location-required-notice', 'location-confirmed-message', 'geocode-status', 'stand-name-preview'], true)) return null;
        if (in_array($id, ['submission-map', 'stand-update-map'], true)) return ['kind' => 'position', 'prefix' => '', 'when' => ['fixed']];
        if ($id === 'add-mobile-route-stop') return ['kind' => 'addStop', 'text' => 'Weiteren Verkaufsort hinzufügen'];
        if ($node->hasAttribute('data-social-campaign')) return ['kind' => 'link', 'text' => 'Beiträge für Social Media gestalten', 'url' => '/native-social/' . explode('/', $node->getAttribute('data-endpoint'))[2]];
        if ($id === 'massenimport') return ['kind' => 'link', 'text' => 'Massenimport im Browser öffnen', 'url' => (string) parse_url($this->path, PHP_URL_PATH) . '/massenimport'];
        if ($node->hasAttribute('data-turnstile-lazy')) return ['kind' => 'challenge', 'action' => $node->getAttribute('data-action'), 'integrityPlatforms' => \App\Services\NativeIntegrity::platforms()];
        if (str_contains($node->getAttribute('class'), 'ad-slot') || $node->hasAttribute('data-ad-column')) return null;
        if ($tag === 'form') return $this->form($node);
        if (in_array($tag, ['input', 'select', 'textarea'], true)) return $this->field($node);
        if ($tag === 'button') {
            if (($node->getAttribute('type') ?: 'submit') === 'submit') return ['kind' => 'submit', 'text' => $this->text($node), 'name' => $node->getAttribute('name'), 'value' => $node->getAttribute('value'), 'action' => $node->getAttribute('formaction')];
            return null;
        }
        if ($tag === 'a') {
            $url = $this->url($node->getAttribute('href'));
            if (preg_match('#^/admin(?:/|-|$)#', $url)) return null;
            return ['kind' => 'link', 'text' => $this->text($node) ?: 'Öffnen', 'url' => $url, 'download' => $node->hasAttribute('download')];
        }
        if ($tag === 'img') return ['kind' => 'image', 'url' => $node->getAttribute('src'), 'text' => $node->getAttribute('alt'), 'width' => (int) $node->getAttribute('width'), 'height' => (int) $node->getAttribute('height')];
        if ($tag === 'details') {
            $summary = $node->getElementsByTagName('summary')->item(0);
            return ['kind' => 'section', 'text' => $summary ? $this->text($summary) : 'Weitere Informationen', 'id' => $id, 'nodes' => $this->children($node), 'when' => $this->rules($node)];
        }
        if (preg_match('/^h[1-6]$/', $tag) || $tag === 'legend') return ['kind' => 'heading', 'text' => $this->text($node), 'id' => $id];
        if ($tag === 'summary') return null;
        if ($tag === 'label' && $this->xpath->query('.//input|.//select|.//textarea', $node)->length) {
            return ['kind' => 'group', 'nodes' => [...array_values(array_filter(array_map(fn($field) => $this->field($field), iterator_to_array($this->xpath->query('.//input|.//select|.//textarea', $node))))), ...array_values(array_filter(array_map(fn($link) => $this->node($link), iterator_to_array($this->xpath->query('.//a', $node)))))]];
        }
        if ($tag === 'br') return ['kind' => 'text', 'text' => '\n'];
        $children = $this->children($node);
        if (!$children) return null;
        $result = ['kind' => 'group', 'id' => $id, 'tag' => $tag, 'nodes' => $children, 'when' => $this->rules($node)];
        if ($node->hasAttribute('data-route-stop')) {
            $input = $node->getElementsByTagName('input')->item(0);
            if ($input && preg_match('/^route_stops\[(\d+)\]/', $input->getAttribute('name'), $match)) {
                $result['routeIndex'] = (int) $match[1];
                $result['nodes'][] = ['kind' => 'position', 'prefix' => 'route_stops[' . $match[1] . ']'];
                $result['nodes'][] = ['kind' => 'removeStop', 'routeIndex' => (int) $match[1], 'text' => 'Verkaufsort entfernen'];
            }
        }
        return $result;
    }

    private function form(\DOMElement $node): array
    {
        return ['kind' => 'form', 'id' => $node->getAttribute('id'), 'method' => strtoupper($node->getAttribute('method') ?: 'GET'), 'action' => $this->url($node->getAttribute('action')), 'nodes' => $this->children($node)];
    }

    private function field(\DOMElement $node): ?array
    {
        $name = $node->getAttribute('name');
        if ($name === '') {
            if ($node->getAttribute('type') !== 'checkbox') return null;
            $name = '_native_consent_' . ++$this->unnamedField;
        }
        $type = $node->tagName === 'input' ? ($node->getAttribute('type') ?: 'text') : $node->tagName;
        $label = $node->getAttribute('aria-label');
        $parent = $node->parentNode;
        while ($parent instanceof \DOMElement && $parent->tagName !== 'form') {
            if ($parent->tagName === 'label') { $copy = $parent->cloneNode(true); foreach (['input', 'select', 'textarea'] as $tag) while ($child = $copy->getElementsByTagName($tag)->item(0)) $child->parentNode->removeChild($child); $label = $this->text($copy); break; }
            $parent = $parent->parentNode;
        }
        if ($label === '' && $node->getAttribute('id') !== '') foreach ($this->xpath->query('//label[@for]') as $candidate) if ($candidate->getAttribute('for') === $node->getAttribute('id')) $label = $candidate->getAttribute('aria-label') ?: $this->text($candidate);
        $field = ['kind' => 'field', 'name' => $name, 'type' => $type, 'label' => $label ?: $node->getAttribute('placeholder') ?: $name, 'value' => $type === 'textarea' ? $node->textContent : $node->getAttribute('value'), 'required' => ($node->hasAttribute('required') || $node->hasAttribute('data-deletion-required')), 'checked' => $node->hasAttribute('checked'), 'multiple' => $node->hasAttribute('multiple'), 'maxLength' => (int) $node->getAttribute('maxlength'), 'placeholder' => $node->getAttribute('placeholder'), 'accept' => $node->getAttribute('accept')];
        $field['when'] = $this->rules($node);
        $field['categorySlug'] = $node->getAttribute('data-category-slug');
        $field['minLength'] = (int) $node->getAttribute('minlength');
        $field['min'] = $node->getAttribute('min');
        $field['max'] = $node->getAttribute('max');
        if (in_array($type, ['checkbox', 'radio'], true) && $field['value'] === '') $field['value'] = 'on';
        if ($type === 'select') {
            $field['options'] = [];
            foreach ($node->getElementsByTagName('option') as $option) {
                $value = $option->hasAttribute('value') ? $option->getAttribute('value') : $this->text($option);
                $field['options'][] = ['value' => $value, 'label' => $this->text($option), 'provider' => $option->getAttribute('data-provider-slug'), 'allowedProviders' => $option->getAttribute('data-allowed-provider-slugs'), 'privateUnavailable' => $option->hasAttribute('data-private-unavailable')];
                if ($option->hasAttribute('selected')) $field['value'] = $value;
            }
            if ($field['value'] === '' && !array_filter($field['options'], static fn($option) => $option['value'] === '')) $field['value'] = $field['options'][0]['value'] ?? '';
        }
        return $field;
    }

    private function rules(\DOMElement $node): array
    {
        $rules = [];
        while ($node instanceof \DOMElement && $node->tagName !== 'form') {
            $id = $node->getAttribute('id');
            if (in_array($id, ['business-address-intro', 'business-country-field', 'mobile-route-planner'], true)) $rules[] = 'mobile';
            if (in_array($id, ['fixed-location-intro', 'no-official-address-field', 'location-description-field', 'submission-map-wrap', 'privacy-location'], true)) $rules[] = 'fixed';
            if (in_array($id, ['co-operator-registration', 'operator-payment-fields', 'operator-access-info'], true)) $rules[] = 'own';
            if (in_array($id, ['third-party-fields', 'third-party-egg-note', 'stand-update-eggs-visitor'], true)) $rules[] = 'found';
            if ($id === 'deletion-proof-fields') $rules[] = 'deletion';
            if ($id === 'custom-name-field') $rules[] = 'customName';
            if (in_array($id, ['egg-confirmation', 'operator-egg-confirmation', 'stand-update-eggs'], true)) $rules[] = 'eggs';
            if ($node->hasAttribute('data-commercial-category')) $rules[] = 'commercial';
            if ($node->hasAttribute('data-agricultural-help')) $rules[] = 'agricultural';
            if ($node->hasAttribute('data-organic-fields')) $rules[] = 'organic';
            if ($node->hasAttribute('data-update-section')) $rules[] = 'update:' . $node->getAttribute('data-update-section');
            $node = $node->parentNode;
        }
        return array_values(array_unique($rules));
    }
}
