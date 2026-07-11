/**
 * KMD Docs Pro admin bundle entry point (Milestone M6).
 *
 * Only loaded on this plugin's own admin screens
 * (`Core\Providers\AdminProvider`'s `kmd_docs_pro/admin/screens` allowlist) —
 * never globally across wp-admin.
 */

import { initColorFields } from './color-picker';
import { initHeaderBuilder } from './header-builder';
import { initMediaPickers } from './media-picker';
import { initNavigationBuilder } from './navigation-builder';
import { initSettingsTabs } from './settings-tabs';
import { initWizardStepper } from './wizard-stepper';

document.addEventListener( 'DOMContentLoaded', () => {
	initSettingsTabs();
	initMediaPickers();
	initColorFields();
	initNavigationBuilder();
	initHeaderBuilder();
	initWizardStepper();
} );
