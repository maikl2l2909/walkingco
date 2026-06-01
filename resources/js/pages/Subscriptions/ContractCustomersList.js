import React, {useCallback, useEffect, useState} from 'react';
import {withRouter} from 'react-router-dom';
import {
  Card,
  Filters, Pagination,
  ResourceList, Spinner,
} from "@shopify/polaris";
import CustomerRow from "../Customers/components/CustomerRow";
import useDebounce from "../../helpers/use-debounce";

function ContractCustomersList({api}) {

  const [queryValue, setQueryValue] = useState(null);
  const [customers, handleCustomers] = useState([]);
  const [page, handlePage] = useState(1);
  const [customersLimit, handleCustomersLimit] = useState(50);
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

  const fetchCustomers = (debouncedQuery, page) => {
    setLoaderStatus(true);
    let queryString = `?page=${page}&limit=${customersLimit}`;
    if (debouncedQuery) {
      queryString += `&q=${debouncedQuery}`;
    }

    api.get('/api/contract-customers' + queryString, (err, res) => {
      if (!err) {
        handleCustomers(res);
        setLoaderStatus(false);
      }
    });
  };

  useEffect(() => {
    fetchCustomers(debouncedQuery, page);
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
              hasNext={customers.length === customersLimit}
              onNext={handlePageChange('next')}
            />
          </div>
        </div>
        <ResourceList
          items={customers}
          resourceName={{
            singular: 'customer',
            plural: 'customers',
          }}
          renderItem={CustomerRow}
          filterControl={filterControl}
        />
        <div className="pagination-wrapper pagination-margin">
          <Pagination
            hasPrevious={+page > 1}
            onPrevious={handlePageChange('prev')}
            hasNext={customers.length === customersLimit}
            onNext={handlePageChange('next')}
          />
        </div>
      </Card>
    </div>
  );
}

export default withRouter(ContractCustomersList);