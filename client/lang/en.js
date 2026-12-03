if(typeof(ss) == 'undefined' || typeof(ss.i18n) == 'undefined') {
    console.error('Class ss.i18n not defined');
} else {
    ss.i18n.addDictionary('en', {
        'Analytics.DailyHits': 'Daily hits',
        'Analytics.UniqueHits': 'Visits',
        'Analytics.Hits': 'Hits',
        'Analytics.BrowserShare': 'Share',
        'Analytics.Pages': 'Pages',
        'Analytics.URLs': 'URLs',
        'Analytics.Views': 'Page views',
        'Analytics.Visits': 'Visits',
        'Analytics.PagesPerVisit': 'Pages per visit',
        'Analytics.ComparedTo': 'vs. the {days} days before',
        'Analytics.NoComparison': 'No data for the {days} days before',
        'Analytics.AllTime': 'All time'
    });
}