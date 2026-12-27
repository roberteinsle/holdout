<?php

namespace App\Registries;

/**
 * Modules register their Filament resources and pages here (in their service
 * provider); the panel provider reads them. Core never names a module's pages.
 */
class NavigationRegistry
{
    /** @var array<class-string, string> resource class => module */
    private array $resources = [];

    /** @var array<class-string, string> page class => module */
    private array $pages = [];

    /** @var array<class-string, array{class: class-string, label: string, sort: int, also: list<class-string>}> */
    private array $tabs = [];

    /** @param class-string $resource */
    public function resource(string $module, string $resource): void
    {
        $this->resources[$resource] = $module;
    }

    /** @param class-string $page */
    public function page(string $module, string $page): void
    {
        $this->pages[$page] = $module;
    }

    /**
     * A place in the tab bar on phones (at most three besides "Start" and "More").
     * The icon comes from the page or resource. $label is one short English word, translated when shown.
     *
     * @param  class-string  $class  page or resource, also registered above
     * @param  list<class-string>  $also  pages or resources that belong to the same tab
     */
    public function tab(string $class, string $label, int $sort, array $also = []): void
    {
        $this->tabs[$class] = ['class' => $class, 'label' => $label, 'sort' => $sort, 'also' => $also];
    }

    /** @return list<array{class: class-string, label: string, sort: int, also: list<class-string>}> in display order */
    public function tabs(): array
    {
        return collect($this->tabs)->sortBy('sort')->values()->all();
    }

    /** @return list<class-string> */
    public function resources(): array
    {
        return array_keys($this->resources);
    }

    /** @return list<class-string> */
    public function pages(): array
    {
        return array_keys($this->pages);
    }
}
