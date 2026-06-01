import React, {useCallback, useEffect, useState} from 'react';
import {withRouter} from 'react-router-dom';
import {
  Card,
  Filters, Pagination,
  ResourceList, Spinner,
} from "@shopify/polaris";
import useDebounce from "../../helpers/use-debounce";
import GiftCardRow from './components/GiftCardRow';

function GiftCardsList({api}) {
  const [sortValue, setSortValue] = useState('last_updated_at_desc');
  const [queryValue, setQueryValue] = useState(null);
  const [items, setItems] = useState([]);
  const [page, handlePage] = useState(1);
  const [itemsPerPage] = useState(50);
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

  const fetchItems = (debouncedQuery, page, sortValue) => {
    setLoaderStatus(true);
    let queryString = `?page=${page}&sort_by=${sortValue}&limit=${itemsPerPage}`;
    if (debouncedQuery) {
      queryString += `&q=${debouncedQuery}`;
    }

    api.get(`/api/giftcards${queryString}`, (err, res) => {
      if (!err) {
        setItems(res.data);
      }
      setLoaderStatus(false);
    });
  };

  useEffect(() => {
    fetchItems(debouncedQuery, page, sortValue);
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
              hasNext={items.length === itemsPerPage}
              onNext={handlePageChange('next')}
            />
          </div>
        </div>
        <ResourceList
          items={items}
          resourceName={{
            singular: 'gift card',
            plural: 'gift cards',
          }}
          renderItem={GiftCardRow}
          sortValue={sortValue}
          sortOptions={[
            {label: 'Newest update', value: 'last_updated_at_desc'},
            {label: 'Oldest update', value: 'last_updated_at_asc'},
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
            hasNext={items.length === itemsPerPage}
            onNext={handlePageChange('next')}
          />
        </div>
      </Card>
    </div>
  );
}

export default withRouter(GiftCardsList);