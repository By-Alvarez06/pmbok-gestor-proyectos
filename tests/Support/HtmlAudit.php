<?php

declare(strict_types=1);

namespace Tests\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Auditoría de accesibilidad verificable sobre el HTML renderizado (spec 012, FR-002).
 * Cubre estructura y nombres accesibles; el contraste, el foco y el lector de pantalla se revisan a mano (docs/auditoria-ux.md).
 */
final class HtmlAudit
{
    private const array NON_LABELLED_INPUTS = ['hidden', 'submit', 'button', 'reset', 'image'];

    /**
     * @return list<array{rule: string, detail: string}>
     */
    public static function check(string $html): array
    {
        $document = new DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();
        $xpath = new DOMXPath($document);
        $violations = [];

        $add = static function (string $rule, string $detail) use (&$violations): void {
            $violations[] = ['rule' => $rule, 'detail' => $detail];
        };

        $root = $xpath->query('//html')->item(0);
        if (! $root instanceof DOMElement || ! str_starts_with(strtolower($root->getAttribute('lang')), 'es')) {
            $add('lang', 'El elemento html debe declarar lang="es".');
        }

        $title = $xpath->query('//head/title')->item(0);
        if ($title === null || trim($title->textContent) === '') {
            $add('title', 'La página no tiene título.');
        }

        $h1s = $xpath->query('//h1');
        if ($h1s === false || $h1s->length !== 1) {
            $add('h1-unico', 'Debe haber exactamente un h1; hay '.($h1s === false ? 0 : $h1s->length).'.');
        } else {
            $h1 = $h1s->item(0);
            if (! $h1 instanceof DOMElement || $h1->getAttribute('id') !== 'contenido-principal' || $h1->getAttribute('tabindex') !== '-1') {
                $add('h1-foco', 'El h1 debe tener id="contenido-principal" y tabindex="-1".');
            }
        }

        if (($xpath->query('//a[@href="#contenido-principal"]')->length ?? 0) === 0) {
            $add('salto', 'Falta el enlace para saltar al contenido principal.');
        }

        $ids = [];
        foreach ($xpath->query('//*[@id]') ?: [] as $element) {
            if ($element instanceof DOMElement) {
                $ids[$element->getAttribute('id')] = ($ids[$element->getAttribute('id')] ?? 0) + 1;
            }
        }
        foreach ($ids as $id => $count) {
            if ($count > 1) {
                $add('id-duplicado', 'El id "'.$id.'" aparece '.$count.' veces.');
            }
        }

        foreach ($xpath->query('//input|//select|//textarea') ?: [] as $field) {
            if (! $field instanceof DOMElement) {
                continue;
            }
            if ($field->tagName === 'input' && in_array(strtolower($field->getAttribute('type')), self::NON_LABELLED_INPUTS, true)) {
                continue;
            }
            if (! self::hasFieldName($xpath, $field)) {
                $add('etiqueta-campo', 'Campo sin etiqueta: '.self::describe($field));
            }
        }

        foreach ($xpath->query('//table') ?: [] as $table) {
            $caption = $xpath->query('.//caption', $table)->item(0);
            if ($caption === null || trim($caption->textContent) === '') {
                $add('tabla-caption', 'Tabla sin caption.');
            }
        }
        foreach ($xpath->query('//th[not(@scope)]') ?: [] as $th) {
            $add('tabla-th-scope', 'Encabezado sin scope: "'.trim(substr($th->textContent, 0, 40)).'".');
        }

        foreach ($xpath->query('//a[@href]|//button') ?: [] as $control) {
            if ($control instanceof DOMElement && ! self::hasAccessibleName($xpath, $control)) {
                $add('nombre-accesible', 'Control sin nombre accesible: '.self::describe($control));
            }
        }

        foreach ($xpath->query('//img[not(@alt)]') ?: [] as $img) {
            $add('img-alt', 'Imagen sin texto alternativo: '.self::describe($img));
        }

        foreach ($xpath->query('//*[@*[starts-with(name(), "on")]]') ?: [] as $element) {
            $add('sin-handlers', 'Manejador de eventos en línea en: '.self::describe($element));
        }

        return $violations;
    }

    private static function hasFieldName(DOMXPath $xpath, DOMElement $field): bool
    {
        if (trim($field->getAttribute('aria-label')) !== '' || trim($field->getAttribute('aria-labelledby')) !== '') {
            return true;
        }

        $id = $field->getAttribute('id');
        if ($id !== '' && ($xpath->query('//label[@for="'.$id.'"]')->length ?? 0) > 0) {
            return true;
        }

        return ($xpath->query('ancestor::label', $field)->length ?? 0) > 0;
    }

    private static function hasAccessibleName(DOMXPath $xpath, DOMElement $control): bool
    {
        if (trim($control->textContent) !== '' || trim($control->getAttribute('aria-label')) !== '' || trim($control->getAttribute('title')) !== '' || trim($control->getAttribute('aria-labelledby')) !== '') {
            return true;
        }

        foreach ($xpath->query('.//img[@alt]', $control) ?: [] as $img) {
            if ($img instanceof DOMElement && trim($img->getAttribute('alt')) !== '') {
                return true;
            }
        }

        return false;
    }

    private static function describe(DOMElement $element): string
    {
        return '<'.$element->tagName.($element->getAttribute('id') !== '' ? ' id="'.$element->getAttribute('id').'"' : '').($element->getAttribute('name') !== '' ? ' name="'.$element->getAttribute('name').'"' : '').'>';
    }
}
