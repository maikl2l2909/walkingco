import React, {useState, useCallback, useEffect} from 'react';
import {withRouter} from 'react-router-dom';
import {
  Badge,
  Filters,
  Card,
  ResourceItem,
  ResourceList,
  Tabs, Pagination,
} from "@shopify/polaris";
import api from '../../components/Api';
import {showMessage} from "../../utils";
import useDebounce from "../../helpers/use-debounce";
import Rating from "./components/Rating";
import ProductReviewsStats from './components/ProductReviewsStats';

const ReviewsList = ({match}) => {
  const [selected, setSelected] = useState(0);
  const [selectedItems, setSelectedItems] = useState([]);
  const [queryValue, setQueryValue] = useState(null);
  const [reviews, setReviews] = useState([]);
  const [page, handlePage] = useState(1);
  const debouncedQuery = useDebounce(queryValue, 600);
  const [stats, setStats] = useState({});
  const [statusTag, setStatusTag] = useState('');

  const reviewsPerPage = 50;
  const tabs = [
    {
      id: 'all-reviews',
      content: 'All reviews',
      accessibilityLabel: 'All reviews',
      panelID: 'all',
    },
    {
      id: 'unpublished-reviews',
      content: 'Unpublished',
      panelID: 'unpublished',
    },
    {
      id: 'published-reviews',
      content: 'Published',
      panelID: 'published',
    },
    {
      id: 'flagged-reviews',
      content: 'Flagged',
      panelID: 'flagged',
    },
    {
      id: 'spam-reviews',
      content: 'Spam',
      panelID: 'spam',
    },
  ];

  useEffect(() => {
    fetchReviews()
  }, [page, debouncedQuery]);

  const fetchReviews = (tab) => {
    const status = tab ? tab.panelID : statusTag ? statusTag : 'all';
    setStatusTag(status);
    // const status = tab ? tab.panelID : 'all';
    handlePage(page);
    let url = `/api/reviews?status=${status}&limit=${reviewsPerPage}&page=${page}`;
    if (debouncedQuery) {
      url += `&query=${debouncedQuery}`;
    }

    if (match.path === '/a/reviews/products/:id') {
      url += `&product_id=${match.params.id}`;
    }

    api.get(url, (err, res) => {
      if (!err) {
        return setReviews(res);
      }

      showMessage('Error', err.message, 'error');
    });
  };

  useEffect(() => {
    if (match.params.id) {
      fetchProduct();
    }
  }, []);

  const fetchProduct = () => {
    api.get(`/api/reviews/products/${match.params.id}/stats`, (err, res) => {
      if (!err) {
        return setStats(res);
      }

      showMessage('Error', err.message, 'error');
    });
  };

  const handleTabChange = useCallback(
    (selectedTabIndex) => {
      const tab = tabs[selectedTabIndex];
      fetchReviews(tab);
      setSelected(selectedTabIndex);
    }, []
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

  const handleQueryValueChange = useCallback(
    (value) => setQueryValue(value),
    [],
  );
  const handleQueryValueRemove = useCallback(() => setQueryValue(null), []);
  const handleClearAll = useCallback(() => {
    handleQueryValueRemove();
  }, [handleQueryValueRemove]);

  const resourceName = {
    singular: 'review',
    plural: 'reviews',
  };

  const unflagSelectedReviews = () => {
    api.put('/api/reviews/unflag', {ids: selectedItems}, (err, res) => {
      if (!err) {
        return showMessage('Success', res.message, 'success');
      }

      return showMessage('Error', err.message, 'error');
    });
  };

  const publishSelectedReviews = () => {
    api.put('/api/reviews/publish', {ids: selectedItems}, (err, res) => {
      if (!err) {
        setReviews(prevState => prevState.map(review => {
          if (selectedItems.indexOf(review.id) !== -1) {
            return {
              ...review,
              status: 'published',
            };
          }
          return review;
        }));

        return showMessage('Success', res.message, 'success');
      }

      return showMessage('Error', err.message, 'error');
    });
  };

  const unpublishSelectedReviews = () => {
    api.put('/api/reviews/unpublish', {ids: selectedItems}, (err, res) => {
      if (!err) {
        setReviews(prevState => prevState.map(review => {
          if (selectedItems.indexOf(review.id) !== -1) {
            return {
              ...review,
              status: 'unpublished',
            };
          }
          return review;
        }));

        return showMessage('Success', res.message, 'success');
      }

      return showMessage('Error', err.message, 'error');
    });
  };

  const deleteSelectedReviews = () => {
    api.post('/api/reviews/delete', {ids: selectedItems}, (err, res) => {
      if (!err) {
        setReviews(reviews.filter(review => {
          return selectedItems.indexOf(review.id) === -1;
        }));
        return showMessage('Success', res.message, 'success');
      }

      return showMessage('Error', err.message, 'error');
    });
  };

  const bulkActions = [
    {
      content: <p className='bulk-action-wrapper'>Unflag selected reviews</p>,
      onAction: unflagSelectedReviews,
    },
    {
      content: <p className='bulk-action-wrapper'>Publish selected reviews</p>,
      onAction: publishSelectedReviews,
    },
    {
      content: <p className='bulk-action-wrapper'>Unpublish selected reviews</p>,
      onAction: unpublishSelectedReviews,
    },
    {
      destructive: true,
      content: <p className='bulk-action-wrapper'>Delete selected values</p>,
      onAction: deleteSelectedReviews,
    }
  ];

  const renderItem = (item) => {
    const {id, rating, title, body, author, status} = item;
    const productId = item.product.id;
    const productName = item.product.product_name;
    const postedAt = item.posted_at;

    let reviewStatus = 'success';
    if (status === 'spam') {
      reviewStatus = 'warning';
    } else if (status === 'unpublished') {
      reviewStatus = 'attention';
    }

    return (
      <ResourceItem
        id={id}
        url={null}
        accessibilityLabel={`View details for review`}
        persistActions
        shortcutActions={[
          {
            content: 'View review',
            accessibilityLabel: `View review`,
            url: `/a/reviews/${id}`,
          },
        ]}
      >
        <div className="review-row">
          <div className="review-row__rating">
            <Rating rating={rating}/>
          </div>
          <div className="review-row__body">
            <p><a href={`/a/reviews/${id}`}>{title}</a></p>
            <p>{body}</p>
            <p>- {author} on <a href={`/a/reviews/products/${productId}`}>{productName}</a></p>
          </div>
          <div className="review-row__date">
            <span>{postedAt ? postedAt.split(' ')[0] : ''}</span>
          </div>
          <div className="review-row__status">
            <Badge status={reviewStatus}>{status}</Badge>
          </div>
        </div>
      </ResourceItem>
    );
  };

  const filterControl = (
    <Filters
      queryValue={queryValue}
      onQueryChange={handleQueryValueChange}
      onQueryClear={handleQueryValueRemove}
      onClearAll={handleClearAll}
      filters={[]}
    />
  );

  const buttonBack = window.location.pathname !== '/a/reviews'
      ? <div className="back-to-link"><a href="/a/reviews"><i className="fa fa-angle-double-left"/> Back to all reviews</a></div>
      : '';

  return (
    <div className="reviews">
    {buttonBack}
      {match.params.id ? <ProductReviewsStats stats={stats} /> : null}
      <Card>
        <Tabs tabs={tabs} selected={selected} onSelect={handleTabChange}>
          <Card.Section>
            <ResourceList
              resourceName={resourceName}
              items={reviews}
              renderItem={renderItem}
              selectedItems={selectedItems}
              onSelectionChange={setSelectedItems}
              bulkActions={bulkActions}
              filterControl={filterControl}
              isFiltered={false}
            />
            <div className="pagination-wrapper pagination-margin">
              <Pagination
                hasPrevious={+page > 1}
                onPrevious={handlePageChange('prev')}
                hasNext={reviews.length === reviewsPerPage}
                onNext={handlePageChange('next')}
              />
            </div>
          </Card.Section>
        </Tabs>
      </Card>
    </div>
  );
};

export default withRouter(ReviewsList);
