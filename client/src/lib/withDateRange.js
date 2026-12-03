import React, { Component } from 'react';
import { getDaysShown, onDaysShownChange, fetchChartData } from 'lib/analyticsRange';

/**
 * Loads the chart data of the wrapped field for the selected date range and
 * reloads it whenever the range changes. The server renders the field with all
 * data; it is replaced as soon as the data for the selected range has arrived.
 */
const withDateRange = (WrappedComponent, name) => {
  class WithDateRange extends Component {
    constructor(props) {
      super(props);

      this.state = {
        chartData: props.chartData,
        version: 0,
        loading: false,
      };
    }

    componentDidMount() {
      this.mounted = true;
      this.unsubscribe = onDaysShownChange((days) => this.load(days));
      this.load(getDaysShown());
    }

    componentWillUnmount() {
      this.mounted = false;
      if (this.unsubscribe) {
        this.unsubscribe();
      }
    }

    load(days) {
      const { dataUrl } = this.props;
      if (!dataUrl) {
        return;
      }

      const request = Symbol('request');
      this.currentRequest = request;
      this.setState({ loading: true });

      fetchChartData(dataUrl, days)
        .then((data) => {
          // Ignore outdated responses when the range was changed again meanwhile
          if (!this.mounted || this.currentRequest !== request || !data || data[name] === undefined) {
            return;
          }
          this.setState((state) => ({
            chartData: data[name],
            version: state.version + 1,
            loading: false,
          }));
        })
        .catch(() => {
          if (this.mounted && this.currentRequest === request) {
            this.setState({ loading: false });
          }
        });
    }

    render() {
      const { chartData, version, loading } = this.state;
      return (
        <div style={{ opacity: loading ? 0.5 : 1, transition: 'opacity .2s' }}>
          {/* The key remounts the chart, so components deriving state from chartData pick up the new data */}
          <WrappedComponent key={version} {...this.props} chartData={chartData} />
        </div>
      );
    }
  }

  return WithDateRange;
};

export default withDateRange;
