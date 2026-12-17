# Siteation - Magento 2 Store Info

[![Packagist Version](https://img.shields.io/packagist/v/siteation/magento2-storeinfo?style=for-the-badge)](https://packagist.org/packages/siteation/magento2-storeinfo)
![Supported Magento Versions](https://img.shields.io/badge/magento-%202.4-brightgreen.svg?logo=magento&longCache=true&style=for-the-badge)
[![Hyvä Themes Supported](https://img.shields.io/badge/Hyva_Themes-Supported-3df0af.svg?longCache=true&style=for-the-badge)](https://hyva.io/)
[![Hyvä CMS Supported](https://img.shields.io/badge/Hyva_CMS-Supported-0a144b.svg?longCache=true&style=for-the-badge)](https://hyva.io/)
![License](https://img.shields.io/github/license/Siteation/magento2-storeinfo?color=%23234&style=for-the-badge)

The Magento2 StoreInfo module streamlines the process of integrating essential store information into your Magento 2 website. Traditionally,
this information would be added via CMS Static Blocks or hardcoded into templates.

However, the StoreInfo module offers a more efficient method by directly accessing and retrieving values from the store information.

## Key Features:

- Simplified store information integration
- Extends default Magento 2 store information
- Additional fields for enhanced storefront presentation:
  - Extra Store phone number
  - WhatsApp number
  - Chamber of Commerce field

With the StoreInfo module, developers can easily enhance their Magento 2 storefronts with comprehensive and customizable store information.

## Installation

Install the package via;

```bash
composer require siteation/magento2-storeinfo
bin/magento module:enable Siteation_StoreInfo
```

## How to use

The StoreInfo works out of the box by providing store information and store email addresses and displaying them on your storefront.

| Admin        | Storefront   |
| ------------ | ------------ |
| ![preview-1] | ![preview-2] |

[preview-1]: ./assets/storeinfo-admin.webp "Preview of the Magento2 admin store information"
[preview-2]: ./assets/storeinfo.webp "Preview of the Magento2 store information displayed by the Siteation StoreInfo"

Besides this the Siteation Storeinfo also adds even more usefull fields under `Stores > Configration > Siteation > StoreInfo`.

### Socials

| Admin        | Storefront   |
| ------------ | ------------ |
| ![preview-3] | ![preview-4] |

[preview-3]: ./assets/socials-admin.webp "Preview of the Magento2 admin store information Siteation StoreInfo Socials"
[preview-4]: ./assets/socials.webp "Preview of the Siteation StoreInfo Social icons"

### Opening Hours

| Admin        | Storefront   |
| ------------ | ------------ |
| ![preview-5] | ![preview-6] |

[preview-5]: ./assets/storehours-admin.webp "Preview of the Magento2 admin store information Siteation StoreInfo Opening Hours"
[preview-6]: ./assets/storehours.webp "Preview of the Siteation StoreInfo Opening Hours"

### Notices

| Admin        | Storefront   |
| ------------ | ------------ |
| ![preview-7] | ![preview-8] |

[preview-7]: ./assets/notices-admin.webp "Preview of the Magento2 admin store information Siteation StoreInfo Notices"
[preview-8]: ./assets/notices.webp "Preview of the Siteation StoreInfo Notices"

### Open Status

A short live sentence about whether the store is open, based on the Opening Hours,
such as "Open today until 18:00", "Closes in 25 minutes, at 18:00" or "Closed, opens Monday at 09:00".
A coloured dot before the sentence shows the state at a glance.

The status is computed in the browser, in the store timezone.
Pages from the full page cache stay correct, and the sentence changes on the minute the store opens or closes.

Enable it under `Stores > Configuration > Siteation > StoreInfo > Open Status`.
The Opening Hours of Operation must then use a notation like `9:00-18:00`, `9:00-12:00, 13:00-18:00` or `Closed`,
unreadable hours are refused on save. A missing day counts as closed.

- **Opening Hours Exceptions**, dates (`YYYY-MM-DD`) with other hours than usual, such as holidays. Blank hours means closed.
- **Closing Soon** and **Opening Soon**, the minutes before closing and opening that are counted down.
- **Look Ahead**, how many days to look for the next opening. Without one the status is hidden.
- **Time Format**, `09:00` or `9u`.
- **Sentences**, an override for each sentence, blank uses the translated default.

Once enabled, the status shows above the days in the Opening Hours block (`storeinfo.hours.open-status`),
and on Luma also on the left of the header panel from tablet up (`storeinfo.open-status.top` in `header.panel`).
Remove either with `<referenceBlock name="..." remove="true"/>`.

Place it anywhere else with layout XML, any number of times per page, or on Hyvä with the CMS component **Open Status**:

```xml
<referenceContainer name="page.top">
    <block name="page.top.open-status" template="Siteation_StoreInfo::html/open-status.phtml">
        <arguments>
            <argument name="store_info_open_status" xsi:type="object">Siteation\StoreInfo\ViewModel\StoreInfoOpenStatus</argument>
            <argument name="css_classes" xsi:type="string">flex items-center gap-2 text-sm</argument>
            <argument name="show_indicator" xsi:type="boolean">true</argument>
        </arguments>
    </block>
</referenceContainer>
```

On Hyvä the dot colours can be changed on the `storeinfo.open-status.script` block, on Luma they come from `_module.less`:

```xml
<referenceBlock name="storeinfo.open-status.script">
    <arguments>
        <argument name="indicator_classes" xsi:type="array">
            <item name="open" xsi:type="string">bg-green-600</item>
            <item name="closing" xsi:type="string">bg-orange-500</item>
            <item name="opening" xsi:type="string">bg-slate-400</item>
            <item name="closed" xsi:type="string">bg-slate-400</item>
        </argument>
    </arguments>
</referenceBlock>
```

Saving the hours or the open status settings purges the cached pages that show the status.
In developer mode `?open_status_now=2026-12-24T17:40` fakes the current date and time of the store.

Overnight hours, such as `22:00-02:00`, are not supported.

### Hyva CMS

| CMS          | Picker        |
| ------------ | ------------- |
| ![preview-9] | ![preview-10] |

[preview-9]: ./assets/cms.webp "Preview of Hyva CMS with Siteation StoreInfo Components"
[preview-10]: ./assets/cms-picker.webp "Preview of Hyva CMS Picker with Siteation StoreInfo Components"

## Get StoreInfo in your own Template blocks.

First get the viewModel in your template, using the following sample;

<details open><summary>Hyva - Sample Phtml file head</summary>

```php
<?php declare(strict_types=1);

use Hyva\Theme\Model\ViewModelRegistry;
use Magento\Framework\View\Element\Template;
use Magento\Framework\Escaper;
use Siteation\StoreInfo\ViewModel\StoreInfo;

/** @var ViewModelRegistry $viewModels */
/** @var Template $block */
/** @var Escaper $escaper */

/** @var StoreInfo $storeInfo */
$storeInfo = $viewModels->require(StoreInfo::class);
```

</details>

<details><summary>Luma - Sample Phtml file head</summary>

_For Luma templates,_

```php
<?php declare(strict_types=1);

use Magento\Framework\View\Element\Template;
use Magento\Framework\Escaper;
use Siteation\StoreInfo\ViewModel\StoreInfo;

/** @var Template $block */
/** @var Escaper $escaper */

/** @var StoreInfo $storeInfo */
$storeInfo = $block->getData('viewModelStoreInfo');
```

</details>

After this you can load any Magento StoreInfo field as text in your phtml;

```php
<?php
// Get specific predefined store info field
$storeInfo->getPostcode();
$storeInfo->getSalesEmail();

// Get the same as above, using the global functions
$storeInfo->getStoreInfo('postcode'); // 'general/store_information/%s'
$storeInfo->getStoreEmail('email', 'ident_sales'); // 'trans_email/%2$s/%1$s'
```

## More StoreInfo Modules

Interested in what this module does?

We have a whole suite of modules that add even more features to your store,
allowing you to manage specific aspects of your store using StoreInfo.

- [StoreInfo USPS](https://github.com/Siteation/magento2-storeinfo-usps) – Display USPS details in the header, footer, and more.
- [StoreInfo Menus](https://github.com/Siteation/magento2-storeinfo-menus) – Manage static menus, like footer menus, directly from the backend.
- [StoreInfo Payments](https://github.com/Siteation/magento2-storeinfo-payments) – Show active payment methods on the frontend without manually adding them.

