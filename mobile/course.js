// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Pay for an activity or a section from the course page of the Moodle app.
 * The functions used here are in the directory "mobile" of enrol_wallet: common.js and pay.js.
 *
 * @copyright  2026 Mohammad Farouk <phun.for.physics@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The buttons of the page call this.
this.walletPay = async(cmid, sectionid, cost) => {
    const courseid = Number(text('courseid'));
    const services = {quote: 'availability_wallet_mobile_quote', pay: 'availability_wallet_mobile_pay'};

    if (!await payFromWallet(services, {courseid: courseid, cmid: cmid, sectionid: sectionid, cost: cost})) {
        return;
    }

    // What was closed must open in the course page, which stays behind this page.
    await context.CoreCourseProvider.invalidateSections(courseid).catch(() => null);
    context.CoreEventsProvider.trigger('completion_module_viewed', {courseId: courseid, cmId: cmid});

    context.CoreDomUtilsProvider.showAlert('', escapeText(text('done')));
    context.refreshContent(false);
};
