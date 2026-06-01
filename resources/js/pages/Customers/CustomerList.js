import React, {useCallback, useEffect, useState} from 'react';
import {withRouter} from 'react-router-dom';
import {
  Button,
  Card,
  Filters, Pagination,
  ResourceList, Spinner,
} from "@shopify/polaris";
import CustomerRow from "./components/CustomerRow";
import useDebounce from "../../helpers/use-debounce";

function CustomerList({api, history}) {
  const [sortValue, setSortValue] = useState('updated_at_desc');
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

  const fetchCustomers = (debouncedQuery, page, sortValue) => {
    setLoaderStatus(true);
    let queryString = `?page=${page}&sort_by=${sortValue}&limit=${customersLimit}`;
    if (debouncedQuery) {
      queryString += `&q=${debouncedQuery}`;
    }

    api.get('/api/customers' + queryString, (err, res) => {
      if (!err) {
        handleCustomers(res);
        setLoaderStatus(false);
      }
    });
  };

  const createCustomer = () => {
    history.push('/a/customers/create');
  };

  useEffect(() => {
    fetchCustomers(debouncedQuery, page, sortValue);
  }, [debouncedQuery, page, sortValue]);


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
        <Spinner accessibilityLabel="Customer is saving" size="large" color="inkLightest" />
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
          <Button onClick={createCustomer}>Create Customer</Button>
        </div>
        <ResourceList
          items={customers}
          resourceName={{
            singular: 'customer',
            plural: 'customers',
          }}
          renderItem={CustomerRow}
          sortValue={sortValue}
          sortOptions={[
            {label: 'Newest update', value: 'updated_at_desc'},
            {label: 'Oldest update', value: 'updated_at_asc'},
          ]}
          onSortChange={(selected) => {
            setSortValue(selected);
          }}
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

export default withRouter(CustomerList);