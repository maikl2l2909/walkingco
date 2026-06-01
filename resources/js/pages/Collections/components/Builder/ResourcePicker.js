import {
  Button,
  Card,
  Filters,
  Pagination,
  ResourceItem,
  ResourceList,
  Spinner,
  TextStyle,
  Thumbnail
} from "@shopify/polaris";
import React, {useEffect, useState} from "react";
import * as PropTypes from "prop-types";
import {createObserver, onImageInView} from "../../../../utils";
import LazyImage from "../../../../helpers/LazyImage";

const ResourcePicker = ({
                          page,
                          products,
                          query,
                          selectedItems,
                          productsLimit,
                          loading,
                          onSelectionChange,
                          handleQueryChange,
                          handleQueryRemove,
                          addProductsToCollection,
                          removeProductsFromCollection,
                          onPageChange
                        }) => {
  const [imageObserver, setImageObserver] = useState(null);

  useEffect(() => {
    const imageObserver = createObserver(onImageInView);
    setImageObserver(imageObserver);

    return () => {
      imageObserver.disconnect();
    }
  }, []);

  const resourceName = {
    singular: 'product',
    plural: 'products',
  };

  const items = products.map(product => ({
    id: product.id,
    name: product.name,
    image: product.image,
    selected: product.selected,
  }));

  const promotedBulkActions = [
    {
      content: 'Add products',
      onAction: addProductsToCollection,
    },
    {
      content: 'Remove products',
      onAction: removeProductsFromCollection,
    },
  ];

  const filterControl = (
    <Filters
      queryValue={query}
      filters={[]}
      onQueryChange={handleQueryChange}
      onQueryClear={handleQueryRemove}
    >
      <div style={{paddingLeft: '0px'}}>
        <Button default onClick={() => console.log('Products founded')}>Browse</Button>
      </div>
    </Filters>
  );

  const renderItem = (item) => {
    const {id, image, name, selected} = item;
    const media = <LazyImage observer={imageObserver} src={image} alt={name} isThumbnail={true}/>;

    const shortcutActions = [];
    if (selected) {
      shortcutActions.push({content: 'Remove', onAction: () => removeProductsFromCollection([id]) });
    } else {
      shortcutActions.push({content: 'Add', onAction: () => addProductsToCollection([id]) });
    }

    return (
      <ResourceItem
        id={id}
        url=''
        media={media}
        accessibilityLabel={`View details for ${name}`}
        shortcutActions={shortcutActions}
        persistActions
      >
        <h5>
          <TextStyle variation="strong">{name}</TextStyle>
        </h5>
      </ResourceItem>
    );
  };

  const loader = loading ? (<div className="products-loading-small">
    <Spinner accessibilityLabel="Products are loading" size="small" color="teal" />
  </div>) : null;

  return (
    <React.Fragment>
      <TextStyle variation="strong">Select Products:</TextStyle>
      <div className="manual-products">
        {loader}
        <Card>
          <ResourceList
            resourceName={resourceName}
            items={items}
            renderItem={renderItem}
            selectedItems={selectedItems}
            onSelectionChange={onSelectionChange}
            promotedBulkActions={promotedBulkActions}
            filterControl={filterControl}
          />
          <div className="pagination-wrapper">
            <Pagination
              hasPrevious={page > 1}
              onPrevious={() => {onPageChange('prev')}}
              hasNext={products.length === productsLimit}
              onNext={() => {onPageChange('next')}}
            />
          </div>
        </Card>
      </div>
    </React.Fragment>
  );
};

ResourcePicker.propTypes = {
  page: PropTypes.number.isRequired,
  products: PropTypes.array.isRequired,
  query: PropTypes.string,
  selectedItems: PropTypes.array.isRequired,
  productsLimit: PropTypes.number.isRequired,
  onSelectionChange: PropTypes.func.isRequired,
  handleQueryChange: PropTypes.func.isRequired,
  handleQueryRemove: PropTypes.func.isRequired,
  addProductsToCollection: PropTypes.func.isRequired,
  removeProductsFromCollection: PropTypes.func.isRequired,
  onPageChange: PropTypes.func.isRequired,
};

export default ResourcePicker;