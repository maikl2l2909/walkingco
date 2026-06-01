import React from 'react';
import PropTypes from 'prop-types';
import {
  Card, TextStyle,
} from "@shopify/polaris";
import Title from './Builder/Title';
import Conditions from "./Builder/Conditions";
import Sorting from './Builder/Sorting';
import Type from "./Builder/Type";
import Description from "./Builder/Description";
import Handle from "./Builder/Handle";
import StoresList from "./Builder/StoresList";

function CollectionBuilder({
                             api,
                             products,
                             selectedItems,
                             queryValue,
                             stores,
                             collection,
                             onCollectionChange,
                             onFileUpload,
                             onDescriptionChange,
                             setCollectionCondition,
                             onCollectionStoreChange,
                             applyFilter,
                           }) {

  return (
    <Card>
      <div className="collection-builder">
        <StoresList
          storeId={+collection.store_id}
          stores={stores}
          disabled={!!collection.id}
          api={api}
          onStoreChange={onCollectionStoreChange}/>
        <Title
          title={collection.title}
          onTitleChange={onCollectionChange}
        />
        <Type
          type={collection.type}
          onTypeChange={onCollectionChange}
        />
        <Conditions
          api={api}
          collection={collection}
          setCollectionCondition={setCollectionCondition}
          onFileUpload={onFileUpload}
          onConditionChange={onCollectionChange}
          applyFilter={applyFilter}
        />
        <Sorting
          isManualInactive={!collection.id}
          sort_order={collection.sort_order}
          downWeightFactor={collection.downWeightFactor}
          onSortChange={onCollectionChange}
        />
        <Description
          title='Collection Description:'
          description={collection.description}
          onDescriptionChange={onDescriptionChange}
         />
        <Handle
          handle={collection.handle}
          onHandleChange={onCollectionChange}
        />
      </div>
    </Card>
  );
}

CollectionBuilder.defaultProps = {
  collection: {},
};

CollectionBuilder.propTypes = {
  collection: PropTypes.object,
  stores: PropTypes.array.isRequired,
  onCollectionChange: PropTypes.func.isRequired,
  onDescriptionChange: PropTypes.func.isRequired,
  applyFilter: PropTypes.func.isRequired,
  onFileUpload: PropTypes.func.isRequired,
};

export default CollectionBuilder;
