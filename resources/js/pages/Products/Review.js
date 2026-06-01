import React, {useState, useEffect, useCallback} from 'react';
import {withRouter} from 'react-router-dom';
import {
  Badge,
  Button,
  Card,
  DisplayText,
  Icon,
  Heading,
  Layout,
  TextContainer,
  TextField,
  TextStyle,
  Thumbnail,
  SkeletonPage,
  SkeletonDisplayText,
  SkeletonBodyText,
  Modal,
} from "@shopify/polaris";
import {
  CancelSmallMinor,
  StarFilledMinor
} from '@shopify/polaris-icons';
import {showMessage} from "../../utils";
import moment from 'moment';
import Rating from "./components/Rating";

const Review = ({match, api, ...rest}) => {
  const [review, setReview] = useState({});
  const [reviewWithStoreProduct, setReviewWithStoreProduct] = useState({});
  const [storeProducts, setStoreProducts] = useState([]);

  const [active, setActive] = useState(false);
  const handleChangeModal = () => {
      setActive(!active);
  }
  const activator = <Button onClick={handleChangeModal}>Edit review</Button>;

  useEffect(() => {
    fetchReview();
  }, []);

  const fetchReview = () => {
    api.get(`/api/reviews/${match.params.id}`, (err, res) => {
      if (!err) {
        setStoreProducts(res.review.product.store_products);
        setReviewWithStoreProduct(res.reviewWithStoreProduct);
        return setReview(res.review);
      }

      showMessage('Error', err.message, 'error');
    })
  };

  const postReview = () => {
    handleChangeModal();
    api.put(`/api/reviews/${match.params.id}`, {
        body: review.body,
        title: review.title
    }, (err, res) => {
        if (!err) {
            showMessage('Success', res.message, 'success');
            return;
        }
        showMessage('Error', err.message, 'error');
    });
  };

  const postReply = () => {
    api.put(`/api/reviews/${match.params.id}`, {
      reply: review.reply
    }, (err, res) => {
      if (!err) {
        showMessage('Success', res.message, 'success');
        return;
      }

      showMessage('Error', err.message, 'error');
    });
  };

  const handleChange = (value) => {
    setReview(prevState => ({...prevState, reply: value}));
  };

  const handleChangeReviewBody = (value) => {
      setReview(prevState => ({...prevState, body: value}));
  }

  const handleChangeReviewTitle = (value) => {
        setReview(prevState => ({...prevState, title: value}));
  }

  const toggleReview = useCallback(() => {
    const action = review.status === 'published' ? 'unpublish' : 'publish';
    api.put(`/api/reviews/${action}`, {ids: [review.id]}, (err, res) => {
      if (!err) {
        setReview(prevState => ({
          ...prevState,
          status: action + 'ed',
        }));

        return showMessage('Success', res.message, 'success');
      }

      return showMessage('Error', err.message, 'error');
    });
  }, [review]);

  const listStoreProducts = storeProducts.map( function (storeProduct) {
      return storeProduct.reviews_synced_at
        ? <div key={storeProduct.id.toString()}>
          <p style={{margin: '10px 0 0 0'}}>{storeProduct.store.name}</p>
          <p style={{marginBottom: '5px'}}><a target="_blank" href={`https://${storeProduct.store.myshopify_domain}/products/${storeProduct.shopify_handle}`}>{storeProduct.store.myshopify_domain} </a>
              <i className="fa fa-external-link" aria-hidden="true"></i>
          </p>
          <p style={{fontSize: "0.8em"}}><span>Last synced at: </span><span>{storeProduct.reviews_synced_at}</span></p>
        </div>
        : ''
    }
  );

  const skeletonPage = (<SkeletonPage primaryAction secondaryActions={2}>
    <Layout>
      <Layout.Section secondary>
        <Card subdued>
          <Card.Section>
            <TextContainer>
              <SkeletonDisplayText size="small"/>
              <SkeletonBodyText lines={2}/>
            </TextContainer>
          </Card.Section>
          <Card.Section>
            <SkeletonBodyText lines={2}/>
          </Card.Section>
        </Card>
      </Layout.Section>
    </Layout>
  </SkeletonPage>);

  const reviewPostedAt = review.posted_at ?
    (<span style={{fontSize: '0.7em', fontWeight: 400}}>{moment(review.posted_at).format('MMM DD, Y')}</span>)
    : null;

  let reviewStatus = 'success';
  if (review.status === 'spam') {
    reviewStatus = 'warning';
  } else if (review.status === 'unpublished') {
    reviewStatus = 'attention';
  }

  return (
    <>
    <div className="reviews">
      <div className="back-to-link"><a href="/a/reviews"><i className="fa fa-angle-double-left"/> Back to all reviews</a></div>
      <div className="row" style={{paddingLeft: '15px', paddingBottom: '1em'}}>
        {review.rating ? (<>
            <DisplayText size="large">
              {review.title} {reviewPostedAt}
            </DisplayText>
            <Button plain monochrome size="large" onClick={toggleReview}>
              <span style={{display: 'flex', padding: '0.3em 0'}}>
                <Icon source={CancelSmallMinor} />
                {review.status !== 'published' ? 'Publish' : 'Unpublish'}
              </span>
            </Button></>)
          : (<TextContainer>
            <SkeletonDisplayText size="small"/>
          </TextContainer>)}
      </div>
      <div className="row">
        <div className="col-md-7">
          <Card>
            {review.rating ? (<>
              <Card.Section>
                <div className="review-status">
                  <Rating rating={review.rating}/>
                  <Badge status={reviewStatus}>{review.status}</Badge>
                </div>
                  <div className="pull-right">{activator}</div>
                <TextContainer>
                  <Heading>{review.title}</Heading>
                  <p>{review.body}</p>
                </TextContainer>
              </Card.Section>
              <Card.Section>
                <Card.Subsection>
                  <TextContainer>
                    <TextStyle variation="strong">{review.author} (<a
                      href={`mailto:${review.email}`}>{review.email}</a>)</TextStyle>
                  </TextContainer>
                </Card.Subsection>
              </Card.Section>
            </>) : skeletonPage}
          </Card>
          <Card title="Reply to review">
            <Card.Section>
              <TextField
                label={null}
                placeholder="Add a reply to this review..."
                value={review.reply}
                onChange={handleChange}
                multiline={6}
              />
            </Card.Section>
            <Card.Section>
              <Card.Subsection>
                <div className="reply-actions-wrapper">
                  <Button primary onClick={postReply}>Post reply</Button>
                </div>
              </Card.Subsection>
            </Card.Section>
          </Card>
        </div>
        <div className="col-md-5">
          <Card title="Product Details">
            { review.rating ? (<>
              <Card.Section >
                <Thumbnail
                  source={review.image_1}
                  alt="Black choker necklace"
                />
              </Card.Section>
              <Card.Section>
                <Card.Subsection>
                  <TextContainer>
                    <Heading><a href={`/a/reviews/products/${review.product_id}`}>{review.product_name}</a></Heading>
                    <div className="avg-rating-block">
                      <span><Icon  source={StarFilledMinor}/> { (+review.avg_rating).toFixed(2) }</span>
                      Average rating
                    </div>
                    <TextStyle variation={"subdued"}>
                       {review.total} reviews
                    </TextStyle>
                  </TextContainer>
                </Card.Subsection>
              </Card.Section>
              <Card.Section>
                <Heading>Shopify Stores</Heading>
                  <a target="_blank" href={`https://${reviewWithStoreProduct.myshopify_domain}/products/${reviewWithStoreProduct.shopify_handle}`} >Originally posted on {reviewWithStoreProduct.store_name}</a> <i className="fa fa-external-link" aria-hidden="true"></i>
                  {listStoreProducts}
              </Card.Section>
              </>) : skeletonPage}
          </Card>
        </div>
      </div>
    </div>

    <div>
        <Modal
            activator={activator}
            open={active}
            onClose={handleChangeModal}
            primaryAction={{
                content: 'Change review',
                onAction: postReview,
            }}
        >
            <Modal.Section>
                <TextContainer>
                    <TextField
                        label="Title"
                        value={review.title}
                        onChange={handleChangeReviewTitle}
                        multiline={1}
                    />
                    <TextField
                        label="Body"
                        value={review.body}
                        onChange={handleChangeReviewBody}
                        multiline={4}
                    />
                </TextContainer>
            </Modal.Section>
        </Modal>
    </div>
    </>
  );
};

export default withRouter(Review);