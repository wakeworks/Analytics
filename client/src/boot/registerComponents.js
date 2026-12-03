import Injector from 'lib/Injector';
import AnalyticsSummaryField from 'components/AnalyticsSummaryField';
import AnalyticsHitsField from 'components/AnalyticsHitsField';
import AnalyticsReferrerField from 'components/AnalyticsReferrerField';
import AnalyticsBrowserField from 'components/AnalyticsBrowserField';
import AnalyticsBrowserFamilyField from 'components/AnalyticsBrowserFamilyField';
import AnalyticsBrowserVersionField from 'components/AnalyticsBrowserVersionField';
import AnalyticsDeviceField from 'components/AnalyticsDeviceField';
import AnalyticsOSField from 'components/AnalyticsOSField';
import AnalyticsPagesField from 'components/AnalyticsPagesField';

const registerComponents = () => {
  Injector.component.register('AnalyticsSummaryField', AnalyticsSummaryField);
  Injector.component.register('AnalyticsHitsField', AnalyticsHitsField);
  Injector.component.register('AnalyticsReferrerField', AnalyticsReferrerField);
  Injector.component.register('AnalyticsBrowserField', AnalyticsBrowserField);
  Injector.component.register('AnalyticsBrowserFamilyField', AnalyticsBrowserFamilyField);
  Injector.component.register('AnalyticsBrowserVersionField', AnalyticsBrowserVersionField);
  Injector.component.register('AnalyticsDeviceField', AnalyticsDeviceField);
  Injector.component.register('AnalyticsOSField', AnalyticsOSField);
  Injector.component.register('AnalyticsPagesField', AnalyticsPagesField);
};

export default registerComponents;