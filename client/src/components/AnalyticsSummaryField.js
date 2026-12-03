import i18n from 'i18n';
import React, { Component } from 'react';
import fieldHolder from 'components/FieldHolder/FieldHolder';
import withDateRange from 'lib/withDateRange';
import { getDaysShown, setDaysShown, RANGES } from 'lib/analyticsRange';

const formatNumber = (value, decimals = 0) => new Intl.NumberFormat(undefined, {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals,
}).format(value);

const pagesPerVisit = (totals) => (totals && totals.Visits > 0 ? totals.Views / totals.Visits : null);

/**
 * Change in percent, null if there is nothing to compare with
 */
const change = (current, previous) => {
    if (current === null || previous === null || previous === undefined || previous === 0) {
        return null;
    }
    return ((current - previous) / previous) * 100;
};

class AnalyticsSummaryField extends Component {
    constructor(props) {
        super(props);
        this.state = { daysShown: getDaysShown() };
        this.handleDaysShownChange = this.handleDaysShownChange.bind(this);
    }

    handleDaysShownChange(event) {
        const days = parseInt(event.currentTarget.value, 10);
        this.setState({ daysShown: days });
        // All analytics fields reload their data for this range
        setDaysShown(days);
    }

    renderTile(label, current, previous, decimals = 0) {
        const { chartData } = this.props;
        const delta = change(current, previous);
        let comparison = i18n._t('Analytics.AllTime', 'All time');
        if (chartData.Days > 0) {
            comparison = delta === null
                ? i18n.inject(i18n._t('Analytics.NoComparison', 'No data for the {days} days before'), { days: chartData.Days })
                : i18n.inject(i18n._t('Analytics.ComparedTo', 'vs. the {days} days before'), { days: chartData.Days });
        }

        return (
            <div className="analytics-summary__tile">
                <div className="analytics-summary__label">{label}</div>
                <div className="analytics-summary__value">{current === null ? '–' : formatNumber(current, decimals)}</div>
                <div className="analytics-summary__comparison">
                    {delta !== null && (
                        <span className={`analytics-summary__delta analytics-summary__delta--${delta >= 0 ? 'up' : 'down'}`}>
                            {delta >= 0 ? '+' : '−'}{formatNumber(Math.abs(delta))} %
                        </span>
                    )}
                    {' '}{comparison}
                </div>
            </div>
        );
    }

    render() {
        const { chartData } = this.props;
        const current = chartData.Current || { Views: 0, Visits: 0 };
        const previous = chartData.Previous;

        return (
            <div className="analytics-field__box analytics-summary">
                <div className="choose-box">
                    <div className="choose-box__wrapper">
                        {RANGES.map(([days, label]) => (
                            <div key={days} className={`choose-box__field ${this.state.daysShown === days ? 'active' : ''}`}>
                                <input type="radio" id={`daysshown-${days}`} name="daysshown" value={days} onChange={this.handleDaysShownChange} />
                                <label htmlFor={`daysshown-${days}`}>{label}</label>
                            </div>
                        ))}
                    </div>
                </div>
                <div className="analytics-summary__tiles">
                    {this.renderTile(i18n._t('Analytics.Views', 'Page views'), current.Views, previous ? previous.Views : null)}
                    {this.renderTile(i18n._t('Analytics.Visits', 'Visits'), current.Visits, previous ? previous.Visits : null)}
                    {this.renderTile(i18n._t('Analytics.PagesPerVisit', 'Pages per visit'), pagesPerVisit(current), pagesPerVisit(previous), 1)}
                </div>
            </div>
        );
    }
}

export default fieldHolder(withDateRange(AnalyticsSummaryField, 'AnalyticsSummaryField'));
