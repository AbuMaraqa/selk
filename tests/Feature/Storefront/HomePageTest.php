<?php

it('renders the homepage sections: hero, categories, new arrivals, offers, featured', function () {
    makeSimpleProduct(name: 'سلك');
    makeSimpleProduct(name: 'شبر', variant: ['regular_price' => 3000, 'sale_price' => 2500]);

    $this->get('/ar')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Storefront/Home/Index')
        ->has('hero.title')
        ->has('categories')
        ->has('newArrivals', 2)
        ->has('offers', 1)
        ->has('featured', 0) // nothing flagged: the section stays empty (no top-up)
        ->missing('brands')
        ->missing('spotlight')
        ->missing('bestSellers'));
});

it('lists only products the owner flagged as featured', function () {
    makeSimpleProduct(name: 'عادي');
    $featured = makeSimpleProduct(name: 'مميز', overrides: ['is_featured' => true]);

    $this->get('/ar')->assertInertia(fn ($page) => $page
        ->has('featured', 1)
        ->where('featured.0.id', $featured->id)
        ->has('newArrivals', 2));
});

it('filters the catalog to products on sale', function () {
    makeSimpleProduct(name: 'عادي');
    $sale = makeSimpleProduct(name: 'مخفض', variant: ['regular_price' => 3000, 'sale_price' => 2000]);

    $this->get(route('storefront.shop', ['sale' => 1]))->assertOk()->assertInertia(fn ($page) => $page
        ->has('products.data', 1)
        ->where('products.data.0.id', $sale->id)
        ->where('filters.sale', true));
});
