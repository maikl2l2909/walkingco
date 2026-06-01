import React, {useCallback, useEffect, useState} from 'react';
import {withRouter} from 'react-router-dom';
import {
  Button,
  Card,
  Filters, Pagination,
  ResourceList, Spinner,
} from "@shopify/polaris";
import SubscriptionRow from "./components/SubscriptionRow";
import useDebounce from "../../helpers/use-debounce";

function SubscriptionList({api}) {
  const [queryValue, setQueryValue] = useState(null);
  const [subscriptions, handleSubscriptions] = useState([]);
  const [page, handlePage] = useState(1);
  const [subscriptionsLimit, handleSubscriptionsLimit] = useState(50);
  const debouncedQuery = useDebounce(queryValue, 600);
  const [showLoader, setLoaderStatus] = useState(false);

  const handleQueryValueChange = useCallback(
    (value) => setQueryValue(value),
    [],
  );
  const handlePageChange = (pagination) => useCallback((value) => {
    if (pagination === 'next') {
      handlePage(prevState => prevState + 1);
    }

    if (pagination === 'prev') {
      handlePage(prevState => {
        if (prevState > 1) {
          return prevState - 1;
        }
      });
    }
  }, []);
  const handleQueryValueRemove = useCallback(() => setQueryValue(null), []);
  const handleClearAll = useCallback(() => {
    handleQueryValueRemove();
  }, [handleQueryValueRemove]);

  const fetchSubscriptions = (debouncedQuery, page) => {
    setLoaderStatus(true);
    let queryString = `?page=${page}&limit=${subscriptionsLimit}`;
    if (debouncedQuery) {
      queryString += `&q=${debouncedQuery}`;
    }

    api.get('/api/subscriptions' + queryString, (err, res) => {
      if (!err) {
        handleSubscriptions(res);
        setLoaderStatus(false);
      }
    });
  };

  const createSubscription = () => {
    window.location.href = '/a/subscriptions/create';
  };

  useEffect(() => {
    fetchSubscriptions(debouncedQuery, page);
  }, [debouncedQuery, page]);


  const filterControl = (
    <Filters
      queryValue={queryValue}
      filters={[]}
      onQueryChange={handleQueryValueChange}
      onQueryClear={handleQueryValueRemove}
      onClearAll={handleClearAll}
    />
  );

  const loader = showLoader ? (<span className="custom-loader">
        <Spinner size="large" color="inkLightest" />
      </span>) : null;

  return (
    <div className="customers-list">
      {loader}
      <Card>
        <div className="create-customer-btn">
          <div className="pagination-wrapper">
            <Pagination
              hasPrevious={page > 1}
              onPrevious={handlePageChange('prev')}
              hasNext={subscriptions.length === subscriptionsLimit}
              onNext={handlePageChange('next')}
            />
          </div>
          <Button onClick={createSubscription}>Create Subscription</Button>
        </div>
        <ResourceList
          items={subscriptions}
          resourceName={{
            singular: 'subscription',
            plural: 'subscriptions',
          }}
          renderItem={SubscriptionRow}
          filterControl={filterControl}
        />
        <div className="pagination-wrapper pagination-margin">
          <Pagination
            hasPrevious={+page > 1}
            onPrevious={handlePageChange('prev')}
            hasNext={subscriptions.length === subscriptionsLimit}
            onNext={handlePageChange('next')}
          />
        </div>
      </Card>
    </div>
  );
}

export default withRouter(SubscriptionList);